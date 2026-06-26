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
 * Form for editing ZWEK RAG block instance configuration.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Class for editing ZWEK RAG block instance settings.
 *
 * This class extends block_edit_form to provide configuration options
 * specific to the ZWEK RAG block.
 *
 * @package    block_zwekrag
 * @copyright  2025 Terus e-Learning
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_zwekrag_edit_form extends block_edit_form {
    /**
     * Form definition
     *
     * @param MoodleQuickForm $mform The form being built
     */
    protected function specific_definition($mform) {
        // Section header title.
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        // Title field.
        $mform->addElement('text', 'config_title', get_string('blocktitle', 'block_zwekrag'));
        $mform->setDefault('config_title', get_string('pluginname', 'block_zwekrag'));
        $mform->setType('config_title', PARAM_TEXT);

        // Course scope field.
        $mform->addElement('select', 'config_coursescope',
            get_string('coursescope', 'block_zwekrag'),
            ['0' => get_string('no'), '1' => get_string('yes')]
        );
        $mform->setDefault('config_coursescope', '0');
        $mform->addHelpButton('config_coursescope', 'coursescope', 'block_zwekrag');

        // Response mode field.
        $mform->addElement('select', 'config_responsemode',
            get_string('responsemode', 'block_zwekrag'),
            [
                'search' => get_string('responsemode_search', 'block_zwekrag'),
                'assistant' => get_string('responsemode_assistant', 'block_zwekrag'),
            ]
        );
        $mform->setDefault('config_responsemode', 'search');
        $mform->addHelpButton('config_responsemode', 'responsemode', 'block_zwekrag');

        // Instance system prompt field (only relevant for assistant mode).
        $mform->addElement('textarea', 'config_systemprompt',
            get_string('instance_systemprompt', 'block_zwekrag'),
            ['rows' => 6, 'cols' => 60]
        );
        $mform->setType('config_systemprompt', PARAM_RAW);
        $mform->addHelpButton('config_systemprompt', 'instance_systemprompt', 'block_zwekrag');
        $mform->hideIf('config_systemprompt', 'config_responsemode', 'eq', 'search');

        // Topic fields section (only relevant when coursescope is enabled).
        $mform->addElement('header', 'topicsheader', get_string('topics', 'block_zwekrag'));
        $mform->addHelpButton('topicsheader', 'topics', 'block_zwekrag');

        // Index hidden materials toggle.
        $mform->addElement('advcheckbox', 'config_index_hidden',
            get_string('index_hidden', 'block_zwekrag'), '', [], [0, 1]);
        $mform->setDefault('config_index_hidden', 0);
        $mform->addHelpButton('config_index_hidden', 'index_hidden', 'block_zwekrag');

        // Build course module options for the autocomplete.
        $moduleoptions = [];
        $courseid = $this->page->course->id;
        $hiddensuffix = ' ' . get_string('hidden_suffix', 'block_zwekrag');
        if ($courseid > 1) {
            $modinfo = get_fast_modinfo($courseid);
            foreach ($modinfo->get_cms() as $cm) {
                if ($cm->deletioninprogress) {
                    continue;
                }
                if ($cm->uservisible) {
                    $moduleoptions[$cm->id] = $cm->get_formatted_name();
                } else {
                    $moduleoptions[$cm->id] = $cm->get_formatted_name() . $hiddensuffix;
                }
            }
        }

        // Determine number of topic rows from saved config or submitted data.
        $numtopics = 1;
        if (isset($this->block->config->topic_name) && is_array($this->block->config->topic_name)) {
            $numtopics = max(1, count($this->block->config->topic_name));
        }
        // Check if "add topic" button was pressed (no-submit button increments count).
        $repeathiddenname = 'config_topic_repeats';
        $addbuttonname = 'config_topic_add';
        $numtopics = $this->optional_param($repeathiddenname, $numtopics, PARAM_INT);
        if ($this->optional_param($addbuttonname, '', PARAM_TEXT) !== '') {
            $numtopics += 1;
        }

        // Hidden field to track the number of topic rows.
        $mform->addElement('hidden', $repeathiddenname, $numtopics);
        $mform->setType($repeathiddenname, PARAM_INT);
        $mform->setConstants([$repeathiddenname => $numtopics]);

        // Create topic name + autocomplete pairs individually (not via repeat_elements)
        // so that each autocomplete element gets proper JS initialization.
        $noselectionstr = get_string('topicmodules_none', 'block_zwekrag');
        $topicnamestr = get_string('topicname', 'block_zwekrag');
        $topicmodulesstr = get_string('topicmodules', 'block_zwekrag');
        for ($i = 0; $i < $numtopics; $i++) {
            $mform->addElement('text', "config_topic_name[$i]",
                $topicnamestr . ' ' . ($i + 1));
            $mform->setType("config_topic_name[$i]", PARAM_TEXT);
            $mform->hideIf("config_topic_name[$i]", 'config_coursescope', 'eq', '0');

            $mform->addElement('autocomplete', "config_topic_cmids[$i]",
                $topicmodulesstr, $moduleoptions,
                ['multiple' => true, 'noselectionstring' => $noselectionstr]);
            // Override PARAM_TAGLIST set by autocomplete — we need the raw array of IDs.
            $mform->setType("config_topic_cmids[$i]", PARAM_RAW);
            $mform->hideIf("config_topic_cmids[$i]", 'config_coursescope', 'eq', '0');
        }

        // "Add topic" no-submit button.
        $mform->registerNoSubmitButton($addbuttonname);
        $mform->addElement('submit', $addbuttonname, get_string('addtopic', 'block_zwekrag'),
            ['data-no-submit' => 1, 'data-skip-validation' => 1]);
        $mform->hideIf($addbuttonname, 'config_coursescope', 'eq', '0');

        $mform->hideIf('topicsheader', 'config_coursescope', 'eq', '0');
    }
}
