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

/**
 * English strings.
 *
 * @package    aiprovider_anthropic
 * @copyright  2026 Africa CDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action:generate_text:endpoint'] = 'API endpoint';
$string['apikey'] = 'Anthropic API key';
$string['apikey_help'] = 'An API key from your organisation\'s Anthropic workspace (it normally starts with "sk-ant-api"). Type it here on the Moodle server only; never send it by e-mail or chat. It is sent only to the Anthropic API, in the x-api-key header.';
$string['endpoint'] = 'API endpoint';
$string['maxtokens'] = 'Maximum answer length (tokens)';
$string['maxtokens_help'] = 'The longest answer the model may write. 1024 tokens is about 700 words, more than a course-assistant answer needs.';
$string['maxtokens_range'] = 'Enter a positive number.';
$string['model'] = 'Model';
$string['model_help'] = 'The Claude model to use, for example claude-haiku-5-5 (fastest, lowest cost) or claude-sonnet-5-5.';
$string['pluginname'] = 'Anthropic API provider';
$string['privacy:metadata:aiprovider_anthropic:externalpurpose'] = 'The prompt is sent to the Anthropic API to generate a response. Your Anthropic account settings and agreement determine how Anthropic handles and retains it. No user identifier is sent.';
$string['privacy:metadata:aiprovider_anthropic:model'] = 'The model used to generate the response.';
$string['privacy:metadata:aiprovider_anthropic:prompttext'] = 'The prompt, which for the A-FIRST course assistant contains the learner\'s question and excerpts of approved course text.';
$string['systeminstruction'] = 'System instruction';
$string['temperature'] = 'Temperature';
$string['temperature_help'] = 'Randomness of the answer, from 0 to 1. A-FIRST uses 0, so that the same question always gets the same answer and audits are repeatable (decision D-27).';
$string['temperature_range'] = 'Enter a value from 0 to 1.';
