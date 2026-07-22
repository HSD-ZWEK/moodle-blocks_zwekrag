<?php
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
 * ZWEK RAG block for Moodle.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @author     Khairu Aqsara <khairu@teruselearning.co.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * ZWEK RAG block class
 *
 * @package    block_zwekrag
 * @copyright  2025 Khairu Aqsara
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_zwekrag extends block_base {
    /**
     * Initialize block
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_zwekrag');
    }

    /**
     * This block has global configuration
     *
     * @return bool
     */
    public function has_config() {
        return true;
    }

    /**
     * Multiple instances allowed or not.
     *
     * Allowed, so a course can hold one instance per response mode
     * (e.g. one configured as "search" and one as "assistant").
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
    }

    /**
     * Allow the block to have a configuration page
     *
     * @return boolean
     */
    public function has_instance_config() {
        return true;
    }

    /**
     * Get block content
     *
     * @return stdClass|string Block content
     */
    public function get_content() {
        global $CFG, $COURSE;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();

        // Detect category context for category-scoped filtering.
        $categoryid = 0;
        if ($this->page->context->contextlevel == CONTEXT_COURSECAT) {
            $categoryid = $this->page->context->instanceid;
        }

        // Build topics list from block config.
        $topics = [];
        if (isset($this->config->topic_name) && is_array($this->config->topic_name)) {
            foreach ($this->config->topic_name as $i => $name) {
                $name = trim($name);
                if ($name !== '') {
                    $topics[] = ['name' => $name, 'index' => $i];
                }
            }
        }

        // Topic filtering only makes sense in the structured "search" mode.
        // In assistant mode the answer is free prose, so hide the topic fields.
        $responsemode = $this->config->responsemode ?? 'search';

        // Prepare template context.
        $templatecontext = [
            'courseid' => $COURSE->id,
            'instanceid' => $this->instance->id,
            'categoryid' => $categoryid,
            'hasresponse' => false,
            'hastopics' => !empty($topics) && $responsemode !== 'assistant',
            'topics' => $topics,
        ];

        // Add analytics link if user has capability and analytics is enabled.
        if (get_config('block_zwekrag', 'enableanalytics')) {
            $coursecontext = context_course::instance($COURSE->id);
            if (has_capability('block/zwekrag:viewanalytics', $coursecontext)) {
                $analyticsurl = new moodle_url('/blocks/zwekrag/analytics.php', [
                    'courseid' => $COURSE->id,
                    'instanceid' => $this->instance->id,
                ]);
                $templatecontext['analyticsurl'] = $analyticsurl->out(false);
            }
        }

        // Render the template.
        $this->content->text = $this->page->get_renderer('core')->render_from_template(
            'block_zwekrag/block_content',
            $templatecontext
        );
        $this->content->footer = '';

        return $this->content;
    }

    /**
     * This function is called on your subclass right after an instance is loaded
     */
    public function specialization() {
        if (isset($this->config)) {
            if (empty($this->config->title)) {
                $this->title = get_string('pluginname', 'block_zwekrag');
            } else {
                $this->title = $this->config->title;
            }
        }
    }
}
