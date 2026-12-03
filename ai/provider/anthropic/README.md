# aiprovider_anthropic: Claude for Moodle's AI subsystem

A small Moodle 5.0 AI provider that sends Moodle's **Generate text** action to the Anthropic Messages API. Built for the A-FIRST model comparison (Gate 1.5, D-35); the course assistant uses it like any other provider, so all its safeguards (refusal, citations, support check, back-translation check) apply unchanged.

## Set up (administrator, on the Moodle server)

1. Install the plugin (`ai/provider/anthropic`) and run the upgrade.
2. *Site administration › General › AI › AI providers › Create a new provider instance* → **Anthropic API provider**. Type the API key from the organisation's Anthropic workspace (it normally starts with `sk-ant-api`). **Never send the key by e-mail or chat**; it is stored only in Moodle's configuration and sent only to the Anthropic API.
3. Open the instance's **Generate text** settings: model (`claude-haiku-5-5` by default, or `claude-sonnet-5-5`), maximum answer length (1024 tokens), **temperature 0** (keeps answers repeatable, D-27).
4. Check the connection from the Moodle root:
   ```bash
   php ai/provider/anthropic/cli/check.php
   ```
   It sends one tiny prompt and prints OK, the model, the time and the tokens used. It never prints the key.

## Switching models for a comparison run

Moodle tries every enabled provider for an action in order, so enable **only one** provider for Generate text at a time: disable the Ollama instance and enable the Anthropic one, run `blocks/afirst_assistant/cli/run_audit.php` on the audit and bias sets, then switch back. Each results file records the provider and model.

## Data

The prompt sent to Anthropic contains the learner's question and excerpts of approved course text; no user identifier is sent. How Anthropic handles and retains it is set by the organisation's agreement. Before any use with learners: advisory-team decision, updated information sheet and consent, ethics confirmation (D-35).
