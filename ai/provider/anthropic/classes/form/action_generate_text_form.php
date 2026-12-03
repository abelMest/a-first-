<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace aiprovider_anthropic\form;

use aiprovider_anthropic\process_generate_text;
use core_ai\form\action_settings_form;

/**
 * Settings of the "Generate text" action: model, endpoint, answer length, temperature, system instruction.
 *
 * @package    aiprovider_anthropic
 * @copyright  2026 Africa CDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class action_generate_text_form extends action_settings_form {

    #[\Override]
    protected function definition(): void {
        $mform = $this->_form;
        $config = $this->_customdata['actionconfig']['settings'] ?? [];
        $action = $this->_customdata['action'];
        $mform->addElement('header', 'generalsettingsheader', get_string('general', 'core'));

        $mform->addElement('text', 'model', get_string('model', 'aiprovider_anthropic'), ['size' => 30]);
        $mform->setType('model', PARAM_TEXT);
        $mform->addRule('model', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('model', 'model', 'aiprovider_anthropic');
        $mform->setDefault('model', $config['model'] ?? 'claude-haiku-5-5');

        $mform->addElement('text', 'endpoint', get_string('endpoint', 'aiprovider_anthropic'), ['size' => 40]);
        $mform->setType('endpoint', PARAM_URL);
        $mform->addRule('endpoint', get_string('required'), 'required', null, 'client');
        $mform->setDefault('endpoint', $config['endpoint'] ?? process_generate_text::DEFAULT_ENDPOINT);

        $mform->addElement('text', 'maxtokens', get_string('maxtokens', 'aiprovider_anthropic'), ['size' => 6]);
        $mform->setType('maxtokens', PARAM_INT);
        $mform->addHelpButton('maxtokens', 'maxtokens', 'aiprovider_anthropic');
        $mform->setDefault('maxtokens', $config['maxtokens'] ?? 1024);

        $mform->addElement('text', 'temperature', get_string('temperature', 'aiprovider_anthropic'), ['size' => 4]);
        $mform->setType('temperature', PARAM_FLOAT);
        $mform->addHelpButton('temperature', 'temperature', 'aiprovider_anthropic');
        $mform->setDefault('temperature', $config['temperature'] ?? 0);

        $mform->addElement('textarea', 'systeminstruction', get_string('systeminstruction', 'aiprovider_anthropic'),
            'wrap="virtual" rows="5" cols="20"');
        $mform->setType('systeminstruction', PARAM_TEXT);
        $mform->setDefault('systeminstruction', $config['systeminstruction'] ?? $action::get_system_instruction());

        if (!empty($this->_customdata['returnurl'])) {
            $mform->addElement('hidden', 'returnurl', $this->_customdata['returnurl']);
            $mform->setType('returnurl', PARAM_LOCALURL);
        }
        $mform->addElement('hidden', 'action', $action);
        $mform->setType('action', PARAM_TEXT);
        $mform->addElement('hidden', 'provider', 'aiprovider_anthropic');
        $mform->setType('provider', PARAM_TEXT);
        $mform->addElement('hidden', 'providerid', $this->_customdata['providerid'] ?? 0);
        $mform->setType('providerid', PARAM_INT);
        $this->set_data($config);
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (isset($data['temperature']) && $data['temperature'] !== '' && ($data['temperature'] < 0 || $data['temperature'] > 1)) {
            $errors['temperature'] = get_string('temperature_range', 'aiprovider_anthropic');
        }
        if (isset($data['maxtokens']) && (int)$data['maxtokens'] < 1) {
            $errors['maxtokens'] = get_string('maxtokens_range', 'aiprovider_anthropic');
        }
        return $errors;
    }
}
