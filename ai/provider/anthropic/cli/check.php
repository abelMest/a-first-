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
 * Connection check: send one tiny prompt through each Anthropic provider instance and report the outcome.
 *
 * Run after entering the API key in Site administration > General > AI > AI providers:
 *   php ai/provider/anthropic/cli/check.php
 * Prints success, model, latency and token use. Never prints the key.
 *
 * @package    aiprovider_anthropic
 * @copyright  2026 Africa CDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

\core\cron::setup_user();
$manager = \core\di::get(\core_ai\manager::class);
$instances = $manager->get_provider_instances(['provider' => \aiprovider_anthropic\provider::class]);
if (!$instances) {
    cli_error('No Anthropic provider instance. Create one in Site administration > General > AI > AI providers.');
}
$exit = 0;
foreach ($instances as $provider) {
    $label = "\"{$provider->name}\" (id {$provider->id}" . ($provider->enabled ? ', enabled' : ', disabled') . ')';
    if (!$provider->is_provider_configured()) {
        mtrace("$label: no API key entered.");
        $exit = 1;
        continue;
    }
    $action = new \core_ai\aiactions\generate_text(contextid: \context_system::instance()->id, userid: (int)$USER->id,
        prompttext: 'Reply with the single word OK.');
    $start = microtime(true);
    $response = (new \aiprovider_anthropic\process_generate_text($provider, $action))->process();
    $ms = (int)round((microtime(true) - $start) * 1000);
    if ($response->get_success()) {
        $data = $response->get_response_data();
        mtrace(sprintf('%s: OK in %d ms, model %s, %d input + %d output tokens, reply "%s"', $label, $ms, $data['model'],
            $data['prompttokens'], $data['completiontokens'], trim(core_text::substr($data['generatedcontent'], 0, 40))));
    } else {
        mtrace(sprintf('%s: FAILED (%s) %s', $label, $response->get_errorcode(), $response->get_errormessage()));
        $exit = 1;
    }
}
exit($exit);
