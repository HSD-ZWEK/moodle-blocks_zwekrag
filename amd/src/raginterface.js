/* eslint-disable */
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * JavaScript for ZWEK RAG block.
 *
 * @module     block_zwekrag/raginterface
  * @copyright  2025 Khairu Aqsara <khairu@teruselearning.co.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/ajax', 'core/notification', 'core/str', 'core/event'],
    function(Ajax, Notification, Str, Event) {
    'use strict';

    /**
     * Module level variables.
     */
    var RAGInterface = {};
    var SELECTORS = {
        COMPONENT: '.block_zwekrag',
        FORM: '.rag-form',
        QUERY_INPUT: '[data-region="query-input"]',
        SUBMIT_BUTTON: '[data-action="submit-query"]',
        RESPONSE_AREA: '[data-region="response-area"]',
        RESPONSE_CONTENT: '[data-region="response-content"]',
        RESPONSE_TEXT: '[data-region="response-text"]',
        RESPONSE_METADATA: '[data-region="response-metadata"]',
        LOADING_INDICATOR: '[data-region="loading-indicator"]',
        PLACEHOLDER: '[data-region="placeholder"]',
        TOPIC_SELECT: '[data-region="topic-select"]'
    };

    /**
     * Minimal, safe Markdown -> HTML renderer for assistant answers.
     *
     * The assistant replies in Markdown; the drawer previously escaped everything
     * and only replaced newlines, so bold (**), bullet/numbered lists, headings etc.
     * showed up as raw syntax. This escapes HTML first (XSS-safe) and then converts
     * the common Markdown constructs the model produces.
     *
     * @param {string} md Markdown text
     * @return {string} HTML
     */
    var renderMarkdown = function(md) {
        var esc = String(md)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
        var inline = function(s) {
            return s
                .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
                .replace(/__([^_]+)__/g, '<strong>$1</strong>')
                .replace(/(^|[^*])\*([^*\s][^*]*?)\*(?!\*)/g, '$1<em>$2</em>')
                .replace(/`([^`]+)`/g, '<code>$1</code>');
        };
        var lines = esc.split(/\r?\n/);
        var out = '';
        var listType = null;
        var para = [];
        var flushPara = function() {
            if (para.length) {
                out += '<p>' + inline(para.join('<br>')) + '</p>';
                para = [];
            }
        };
        var closeList = function() {
            if (listType) {
                out += '</' + listType + '>';
                listType = null;
            }
        };
        lines.forEach(function(line) {
            var t = line.trim();
            if (t === '') {
                flushPara();
                closeList();
                return;
            }
            var h = t.match(/^(#{1,6})\s+(.*)$/);
            if (h) {
                flushPara();
                closeList();
                var lvl = Math.min(h[1].length + 2, 6);
                out += '<h' + lvl + '>' + inline(h[2]) + '</h' + lvl + '>';
                return;
            }
            var ul = t.match(/^[-*+]\s+(.*)$/);
            if (ul) {
                flushPara();
                if (listType === 'ol') {
                    closeList();
                }
                if (!listType) {
                    out += '<ul>';
                    listType = 'ul';
                }
                out += '<li>' + inline(ul[1]) + '</li>';
                return;
            }
            var ol = t.match(/^\d+[.)]\s+(.*)$/);
            if (ol) {
                flushPara();
                if (listType === 'ul') {
                    closeList();
                }
                if (!listType) {
                    out += '<ol>';
                    listType = 'ol';
                }
                out += '<li>' + inline(ol[1]) + '</li>';
                return;
            }
            closeList();
            para.push(line);
        });
        flushPara();
        closeList();
        return out;
    };

    /**
     * Initialize the module.
     *
     * @param {string} selector The CSS selector for the RAG block
     */
    RAGInterface.init = function(selector) {
        const container = document.querySelector(selector);
        if (!container) {
            return;
        }

        const form = container.querySelector(SELECTORS.FORM);


        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const query = container.querySelector(SELECTORS.QUERY_INPUT).value.trim();
            if (query) {
                RAGInterface.submitQuery(container, query);
            }
        });
    };

    /**
     * Submit a query to the RAG system.
     *
     * @param {Element} container The RAG block container element
     * @param {string} query The user's query
     */
    RAGInterface.submitQuery = function(container, query) {
        const courseId = container.dataset.courseid;
        const instanceId = container.dataset.instanceid;
        const categoryId = container.dataset.categoryid;
        const topicSelect = container.querySelector(SELECTORS.TOPIC_SELECT);
        const topicIndex = topicSelect ? parseInt(topicSelect.value, 10) : -1;
        const loadingIndicator = container.querySelector(SELECTORS.LOADING_INDICATOR);
        const responseContent = container.querySelector(SELECTORS.RESPONSE_CONTENT);
        const responseText = container.querySelector(SELECTORS.RESPONSE_TEXT);
        const responseMetadata = container.querySelector(SELECTORS.RESPONSE_METADATA);
        // Store a direct reference to the input field
        const queryInputField = container.querySelector(SELECTORS.QUERY_INPUT);
        const contentPlaceholder = container.querySelector(SELECTORS.PLACEHOLDER);

        // Debug log
        console.log('Query input found:', queryInputField);

        // Show loading indicator
        loadingIndicator.classList.remove('hidden');
        contentPlaceholder.classList.add('hidden');
        // Clear previous results
        responseText.textContent = '';
        responseMetadata.textContent = '';
        responseContent.classList.remove('hidden');

        // Make AJAX call
        Ajax.call([{
            methodname: 'block_zwekrag_submit_query',
            args: {
                query: query,
                courseid: courseId,
                instanceid: instanceId,
                categoryid: categoryId,
                topicindex: topicIndex
            },
            done: function(response) {
                // Clear the input field after successful submission
                if (queryInputField) {
                    queryInputField.value = '';
                    console.log('Input field cleared');
                } else {
                    console.error('Query input field not found for clearing');
                }

                loadingIndicator.classList.add('hidden');

                // Assistant mode: show prose text answer directly.
                if (response.responsemode === 'assistant' && response.textanswer) {
                    responseText.innerHTML = '<div class="rag-assistant-response">'
                        + renderMarkdown(response.textanswer) + '</div>';
                // Search mode: show structured chunk results with links.
                } else if (response.answer && Array.isArray(response.answer) && response.answer.length > 0) {
                    // Build the answer DOM with textContent / href properties.
                    // item.content / item.title and the source labels originate
                    // from indexed course content echoed back by the LLM, so they
                    // must never be injected as raw HTML (XSS protection).
                    responseText.textContent = '';
                    var sources = [];
                    response.answer.forEach(function(item, idx) {
                        if (idx > 0) {
                            var hr = document.createElement('hr');
                            hr.className = 'my-2';
                            responseText.appendChild(hr);
                        }
                        if (item.viewurl) {
                            sources.push({
                                title: item.title,
                                url: item.viewurl,
                                coursename: item.coursename || '',
                                categoryname: item.categoryname || '',
                                materialtype: item.materialtype || ''
                            });
                        }
                        var wrap = document.createElement('div');
                        wrap.className = 'rag-response-item mb-2';
                        var body = document.createElement('div');
                        body.className = 'rag-response-content';
                        body.setAttribute('data-content-id', item.id);
                        body.textContent = item.content;
                        wrap.appendChild(body);
                        responseText.appendChild(wrap);
                    });
                    // Deduplicate and append source links at the bottom.
                    if (sources.length > 0) {
                        var seen = {};
                        var uniqueSources = sources.filter(function(s) {
                            if (seen[s.url]) { return false; }
                            seen[s.url] = true;
                            return true;
                        });
                        var box = document.createElement('div');
                        box.className = 'rag-sources mt-3 pt-2 border-top';
                        var small = document.createElement('small');
                        small.className = 'text-muted';
                        small.appendChild(document.createTextNode('Quellen:'));
                        uniqueSources.forEach(function(s) {
                            small.appendChild(document.createElement('br'));
                            var parts = [];
                            if (s.categoryname) { parts.push(s.categoryname); }
                            if (s.coursename) { parts.push(s.coursename); }
                            if (s.materialtype && s.materialtype !== 'Kursinhalt') {
                                parts.push(s.title);
                            }
                            var label = parts.length > 0 ? parts.join(' \u203A ') : s.title;
                            small.appendChild(document.createTextNode('\u2022 '));
                            var a = document.createElement('a');
                            a.href = s.url;                 // URL via property, not markup
                            a.target = '_blank';
                            a.rel = 'noopener noreferrer';
                            a.textContent = label;
                            small.appendChild(a);
                        });
                        box.appendChild(small);
                        responseText.appendChild(box);
                    }
                } else {
                    Str.get_string('noresultsfound', 'block_zwekrag').then(function(str) {
                        responseText.innerHTML = '<p>' + str + '</p>';
                        return;
                    }).catch(Notification.exception);
                }

                // Trigger Moodle filter processing (MathJax/LaTeX rendering).
                Event.notifyFilterContentUpdated(responseText);

                // Show metadata
                responseMetadata.classList.remove('hidden'); // Ensure metadata container is visible

                // Format and display token usage information
                if (response.promptTokenCount !== undefined &&
                    response.responseTokenCount !== undefined &&
                    response.totalTokenCount !== undefined) {

                    Str.get_string('token_usage', 'block_zwekrag', {
                        prompt: response.promptTokenCount,
                        response: response.responseTokenCount,
                        total: response.totalTokenCount
                    }).then(function(str) {
                        responseMetadata.innerHTML = str;
                        return;
                    }).catch(Notification.exception);
                } else {
                    Str.get_string('notokeninformation', 'block_zwekrag').then(function(str) {
                        responseMetadata.innerHTML = '<div class="token-info">' + str + '</div>';
                        return;
                    }).catch(Notification.exception);
                }
            },
            fail: function(error) {
                console.error('Query submission failed:', error);
                Notification.exception(error);
                loadingIndicator.classList.add('hidden');
                contentPlaceholder.classList.remove('hidden');
            }
        }]);
    };

    return RAGInterface;
});
