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

namespace aiprovider_anthropic;

use core_ai\hook\after_ai_provider_form_hook;

/**
 * Adds the API key to the provider instance form. The key is typed in by an administrator on the Moodle server and
 * stored only in Moodle's configuration, never in code, e-mail or chat.
 *
 * @package    aiprovider_anthropic
 * @copyright  2026 Africa CDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_listener {

    /**
     * Provider instance form: the API key.
     *
     * @param after_ai_provider_form_hook $hook
     */
    public static function set_form_definition_for_aiprovider_anthropic(after_ai_provider_form_hook $hook): void {
        if ($hook->plugin !== 'aiprovider_anthropic') {
            return;
        }
        $mform = $hook->mform;
        $mform->addElement('passwordunmask', 'apikey', get_string('apikey', 'aiprovider_anthropic'), ['size' => 75]);
        $mform->setType('apikey', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('apikey', 'apikey', 'aiprovider_anthropic');
        $mform->addRule('apikey', get_string('required'), 'required', null, 'client');
    }
}
