# A-FIRST Decision Log

This is the decision log that Project Plan v3 §9 and Work Plan §9 require: "Captures scope changes, technology choices, and risk decisions with date and approver". The Capstone Proposal §1.6 counts the "documentation of decisions, adaptations, and lessons learned" as an evaluation output in its own right, and §3.6 lists decision-log entries as a qualitative data source.

**Conventions**

- **Approver:**
  - "Fellow" means Dr. Abel Mestie Mekonnen decided.
  - "pending: advisory team" means the entry still needs confirmation at a Friday review (Project Plan §9). The advisory team is Dr. Herman Tolentino, Dr. Tadesse Wuhib, Bekure Tamirat and Adam Terefe.
- **Status:** Proposed, Approved, Superseded or Reopened.
- **Updating entries:** add a new entry rather than editing an approved one. Use "Supersedes D-nn" to link them.
- **Source documents:**

| Short name | File |
|---|---|
| Proposal | `proposals/A-FIRST_Capstone_Proposal.docx` |
| Plan v3 | `proposals/A-FIRST_Project_Plan.docx` |
| Work Plan | `proposals/A-FIRST_Work_Plan.docx` and `A-FIRST_Work_Plan 1.docx` |
| Options | `proposals/AI Integration Options.docx` |
| Rebuild plan | `mossy-stargazing-kazoo.md` |

---

## Security fixes to the Phase 2 build

### D-01: AI log and profile endpoints require authentication

- **Date:** 2026-10-25
- **Decision:**
  - `log_interaction.php` now calls `require_login($courseid)`, rejects guests and checks `confirm_sesskey()` before it writes to `afirst_ai_interaction_log` or `afirst_ai_escalation`.
  - Escalations can only reference the caller's own log rows.
  - `profile_api.php` now calls `require_login()` and `require_sesskey()`.
- **Rationale:** before this change, anyone who could reach the server could write fake learner AI logs and escalations. That corrupts the evaluation data (Proposal §3.6, "AI response logs") and is a data-protection risk (Plan v3 §10).
- **Alternatives:** take the endpoints offline until the rebuild. Rejected because the old build stays running (see D-12).
- **Approver:** Fellow.
- **Status:** Fixed in the source copies in `C:\AFIRST_Backup`.
  - **Open:** whether the fix is deployed on `10.215.70.14` is not recorded. Confirm and log the deployment date.
  - The rebuild replaces both endpoints with Moodle external functions that check login, sesskey and capability (D-02).

### D-02: Secrets moved out of source into environment variables; passwords must be rotated

- **Date:** 2026-10-25
- **Decision:**
  - `remote_tool.py` reads the SSH host, user and password, and the Moodle DB password, from `AFIRST_SSH_HOST`, `AFIRST_SSH_USER`, `AFIRST_SSH_PASSWORD` and `AFIRST_DB_PASSWORD`. It exits if a required password is missing.
  - Passwords travel over stdin, never on a command line.
  - **The SSH/sudo password and the Moodle DB password that used to be in source must be rotated.** Until then, assume they are exposed: they sit in older files, backups and tarballs under `C:\AFIRST_Backup`.
- **Rationale:** the credentials were in plain text in scripts and in backups. Proposal §3.6 Data Management: "All data are stored on Africa CDC infrastructure under existing institutional security controls."
- **Alternatives:** SSH keys instead of passwords. Preferred longer term and recommended to the server admin.
- **Approver:** Fellow (code change).
  - **Pending:** rotation by the Africa CDC server/DB administrator. Not yet confirmed done.
- **Status:** Code fixed. **Rotation outstanding.**

---

## Platform and architecture (rebuild, 2026-10-25)

### D-03: Stay on Moodle 5.0

- **Date:** 2026-10-25
- **Decision:** the rebuild targets Moodle 5.0, the version already on the production VM (`10.215.70.14`, Proposal §4.2). Moodle is not downgraded to 4.5 to gain plugins.
- **Rationale:**
  - Moodle 5.0 core ships the AI subsystem (providers, provider instances with rate limits, AI policy acceptance, course-assistance placement). This covers most of the "Native Moodle AI plugins for chat assistance, summarization, and explanation" (Plan v3 §5.1) without third-party code.
  - Downgrading production is risky and would leave the site on an older branch for the pilot.
- **Alternatives:** downgrade to 4.5 LTS to use `mod_adaptivequiz`, the Nolej plugin and `block_terusrag`. Rejected for the reasons above.
- **Consequences:** D-05, D-06 and D-07.
- **Approver:** Fellow. Ratification **pending: advisory team**.
- **Status:** Approved by the fellow.

### D-04: Grounded chat built as one small Moodle plugin on the core AI subsystem (narrow Option 3 deviation)

- **Date:** 2026-10-25
- **Decision:**
  - Build `block_afirst_assistant`, a standard Moodle block. It:
    - retrieves from approved course sources (BM25 over chunked text, using the logic of `setup_rag_new.py` ported to PHP);
    - refuses when nothing scores above a threshold, or when the model returns `NOT_IN_COURSE`;
    - calls the model only through the core `generate_text` AI action.
  - Every answer shows numbered citations and the Proposal §3.9 disclaimer.
  - Every answer is logged. A "Report a problem" escalation goes to a reviewer queue with a 48-hour SLA.
  - The plugin has a privacy provider.
- **Rationale:**
  - Objective 1 (Proposal §1.4) requires "traceable citations on every response and no open-web access".
  - §3.9 requires the disclaimer, escalation and 48-hour review.
  - §3.6 requires AI response logs and an unanswered-question log.
  - No Moodle 5.0 plugin provides grounded answers with citations and refusal:
    - `block_terusrag` supports 4.1–4.5 only.
    - `block_ai_chat` has no retrieval.
    - DataCurso `local_dttutor` does not document its grounding or where data is stored.
  - Plan v3 §3.2 excludes Option 3 as a "custom recommender on top of Moodle data". This plugin is not a recommender. It is the minimum custom code needed to deliver the grounded chat that Plan v3 §5.1 itself asks for.
  - The Phase 2 `block_ollama_chat` (about 1,300 lines of JavaScript inside a PHP string, raw-SQL tables, a browser calling Ollama directly) is replaced, not extended.
- **Alternatives:**
  1. Core course assistance only (no citations or refusal, so it fails Objective 1).
  2. Wait for a 5.x grounded-chat plugin (none known).
  3. Downgrade to 4.5 for `block_terusrag` (see D-03).
- **Deviation:** Plan v3 §8 and Work Plan §11 say "Plugins over custom code". This is a logged, narrow deviation. Scope is limited to retrieval, answering, logging and escalation. There is no recommendation or learner modelling.
- **Approver:** Fellow. **Pending: advisory team** (scope deviation).
- **Status:** Approved by the fellow, in build.

### D-05: Nolej Moodle plugin dropped; Nolej web app used for H5P authoring

- **Date:** 2026-10-25
- **Decision:** do not install `local_nolej`. Author the Sprint 7 H5P units in the Nolej web app (Pro subscription) and import them into the content bank. If Nolej is not licensed, the fallback is Moodle's built-in H5P editor.
- **Rationale:**
  - `local_nolej` 2025041101 (released 16 April 2025) supports Moodle 4.1–4.5 only. Source: https://moodle.org/plugins/local_nolej/versions (checked 2026-10-25).
  - The proposal's need is H5P at sub-unit level (Plan v3 §5.2 and §5.3; Proposal §4.1 Sprint 7, "Nolej and H5P Conversion"). That need is met without the plugin.
- **Alternatives:** downgrade Moodle (see D-03); wait for a 5.x release.
- **Approver:** **Pending: advisory team** (vendor plan change; budget line in Proposal §4.2).
- **Status:** Proposed.

### D-06: `mod_adaptivequiz` dropped

- **Date:** 2026-10-25
- **Decision:** no Adaptive Quiz activity. Performance-based progression uses core quizzes plus core restrict access (conditional release). See D-09.
- **Rationale:**
  - The latest `mod_adaptivequiz` release (05 October 2025) supports Moodle 2.6–4.5 only. Source: https://marketplace.moodle.com/plugins/mod_adaptivequiz (checked 2026-10-25).
  - The Proposal §4.1 Sprint 3 deliverable "Chat, summarization, and adaptive quiz active in test environment" and Plan v3 §5.1 "Adaptive Quiz activity" cannot be met on 5.0.
- **Alternatives:** downgrade (see D-03).
- **Approver:** **Pending: advisory team**.
- **Status:** Proposed.

### D-07: `logstore_xapi`, **reopened**: the reason for dropping it no longer holds

- **Date:** 2026-10-25
- **Decision:**
  - The rebuild plan dropped `logstore_xapi` as having no Moodle 5.0 support. **That is no longer true:**
    - Release 5.0.3 (21 July 2026) supports Moodle 4.3–5.1.
    - Release 5.2.0 (24 October 2026) supports Moodle 4.5–5.3.
    - Source: https://marketplace.moodle.com/plugins/logstore_xapi/versions (checked 2026-10-25).
  - The rebuild does **not** depend on it. Core `mod_h5pactivity` already stores H5P xAPI statements as attempt data, and core logs plus report builder cover time on task, sequence and quiz attempts.
  - `logstore_xapi` is only needed if the project wants statements in an external LRS.
- **Proposed resolution:** do not install it for the pilot unless the advisory team wants an LRS. If so:
  - an LRS must be hosted on Africa CDC infrastructure (Proposal §3.6, "All data are stored on Africa CDC infrastructure");
  - this adds a Sprint 7 task.
- **Proposal wording:**
  - Proposal §3.6: "Moodle xAPI event stream capturing time on task, content sequence, quiz attempts, and AI assistant interactions".
  - Proposal §3.7: path differentiation is measured from the "xAPI event stream".
  - Both are met by core logs plus H5P attempt data. Name the source as "Moodle logs and H5P xAPI attempt data" in the analysis plan.
- **Approver:** **Pending: advisory team**.
- **Status:** Reopened (corrects the rebuild plan).

### D-08: DataCurso recommender not used

- **Date:** 2026-10-25 (to be confirmed formally at Sprint 6, which the Proposal §4.1 calls "DataCurso Onboarding")
- **Decision:** record DataCurso as "not used" for the pilot. No licence purchase.
- **Rationale:**
  - `block_datacurso_recomendate` ("Recommended courses") recommends whole courses on the student dashboard, using DataCurso's AI provider and ratings. Source: https://moodle.org/plugins/block_datacurso_recomendate (checked 2026-10-25).
  - The pilot is a single course (Proposal §1.7, "a single Moodle course environment"), so course-level recommendations add nothing.
  - The AI Integration Options document §2 itself calls the DataCurso outcome "Course-level personalization".
  - Gap detection inside the course is delivered with core features (D-09).
- **Alternatives:** license DataCurso for learner analytics only. Core report builder covers the same analytics (D-09).
- **Budget effect:** the Proposal §4.2 line "Software licensing (DataCurso, Nolej) 6,000" falls to the Nolej Pro cost only.
- **Approver:** **Pending: advisory team** (removes a named vendor from Plan v3 §12 decision 3).
- **Status:** Proposed.

### D-09: Adaptivity per module, not per competency

- **Date:** 2026-10-25
- **Decision:**
  - The placement test is split into 9 three-question per-module diagnostics.
  - A score of 90% or more on a module's diagnostic fast-tracks that module.
  - A score below 80% on a module's knowledge check unlocks that module's H5P microlearning unit, then a retake.
  - All of this uses core restrict access. Competencies are tracked with the core competency framework (9 parent and 35 child competencies, imported via `tool_lpimportcsv`) but are not used for routing.
- **Rationale:**
  - Grades for individual quiz questions do not reach the gradebook, so core restrict access can only gate on a whole quiz.
  - Routing per competency needs custom learner modelling, which is Option 3 and excluded (Plan v3 §3.2). AI Integration Options §4 says the same: "Deep: Unit-level recommendations (requires custom AI + data tracking)".
  - The Phase 2 per-competency router (`adaptive_router.py`, `gap_detector.py`) was a custom recommender, so it is retired.
- **Effect on metrics:**
  - The Proposal §1.5 secondary question (at least 20% of content bypassed or replaced) and the Plan v3 §7 / Work Plan §8 measure (at least 70% of learners on distinct paths) are both measured per module.
  - Objective 2's "microlearning recommendations at sub-unit granularity" (Proposal §1.4) is met by one H5P unit per module, with H5P interactions inside it. Routing at the level of sub-unit competencies is not met. State this as a limitation.
- **Alternatives:** keep the custom router (Option 3, excluded).
- **Approver:** **Pending: advisory team**.
- **Status:** Proposed.

### D-10: Cloud model for the pilot with caps; local Ollama for development only

- **Date:** 2026-10-25
- **Decision:**
  - The pilot uses a cloud model through a core AI provider instance (OpenAI-compatible). The instance has user and site rate limits, the assistant has a prompt-length cap, and spend is monitored against the cost ceiling.
  - The Moodle admin enters the API key. It never goes in code or in this repository.
  - Ollama (local, 3B to 8B models) is for development and for the open-model column of the evaluation matrix. It is not used in production.
- **Rationale:**
  - Plan v3 §3.2 puts "Production-grade local LLM deployment on Africa CDC servers" out of scope and says to use "cloud or open API endpoints during the pilot".
  - Plan v3 §5.4: "Cost is capped through quotas and prompt-length controls".
  - Proposal §4.2: "Cloud AI API usage (pilot fallback)" with a ceiling of USD 3,000.
  - The Phase 2 build ran `llama3.2` (3B) in production, against plan.
- **Data protection:** no learner identity is sent in prompts, only the question and the approved passages.
  - **Open:** the provider's data-retention terms must be checked against the Africa CDC Data Protection and Privacy Framework (Plan v3 §10). Proposal §3.6 says "No learner data are processed on personal hardware" and data stays "on Africa CDC infrastructure". Questions sent to a cloud API need explicit clearance in the ethics protocol.
- **Model choice:** the evaluation matrix (2 open, 2 cloud; Plan v3 §6 Sprint 3) is run with the 50-question audit harness in Sprint 6 (D-11).
- **Approver:** Fellow. **Pending: advisory team** (vendor and budget), plus ethics.
- **Status:** Superseded by D-25 (2026-11-06): local open models only, no cloud.

---

## Schedule and evaluation

### D-11: BASIC go/no-go moved from Sprint 5 to the end of Sprint 6

- **Date:** 2026-10-25
- **Decision:**
  - The BASIC readiness decision moves from Sprint 5 (October 2026) to the end of Sprint 6 (November 2026). It is taken against the Plan v3 §7 criteria: accuracy of 95% or more on the 50-question set, and 100% traceability.
  - The bias audit (3 language groups, 5 topic areas, Proposal §3.9) moves with it.
  - The DataCurso decision (D-08) and the ethics clearance check stay in Sprint 6.
- **Rationale:**
  - BASIC must be rebuilt (D-04). There is no valid audit result to decide on yet.
  - Proposal §3.9 sets the bias audit at "Sprint 5 (October 2026)", and Proposal §4.1 Sprint 5 says "Go/no-go decision against defined criteria". Both slip by one sprint.
  - Sprint 9 launch (February 2027) is unchanged. Sprints 7 and 8 absorb the ADAPTIVE build.
- **Alternatives:** go/no-go on the old build. Rejected: it fails the plan (no real citations, no audit).
- **Approver:** Fellow. **Pending: advisory team** and the host site supervisor (milestone change).
- **Status:** Approved by the fellow.

### D-12: Phase 2 "cohort" results reclassified as synthetic system testing

- **Date:** 2026-10-25
- **Decision:**
  - `COHORT_DE_EVALUATION_REPORT.md`, `cohort_de_evaluation.json`, `GAP_DETECTION_PROTOCOL_REPORT.md` and `PHASE_2_FINAL_COMPLETION_REPORT.md` (8 September 2026) describe 6 test accounts with scripted attempts (`simulate_learner_attempt.py`). The reported figures are 83.3% bypass and 100% routing accuracy.
  - These are reclassified as **synthetic system testing**. They are not learner evidence and must not be reported as pilot, beta or cohort results.
- **Rationale:**
  - The Proposal §3.2 design is a pre-post within-subject pilot with real enrollees from Sprint 9, after consent (§3.9).
  - No consented participant data exists yet.
  - Some synthetic personas use real people's names. For example, "Adam Terefe (U5)" is an advisory team member. They are test accounts, not participants.
- **Approver:** Fellow. **Pending: advisory team** (to note it in the Sprint review report).
- **Status:** Approved by the fellow.

### D-13: Old build kept running until beta; synthetic data purged before the Sprint 9 baseline

- **Date:** 2026-10-25
- **Decision:**
  - `block_ollama_chat`, the `afirst_*` raw-SQL tables and the test learners stay on production course 2 until the Sprint 8 beta.
  - At the Sprint 8 switchover the old block is hidden on course 2 (`DEPLOYMENT.md`).
  - **Before the Sprint 9 baseline**, the synthetic Phase 2 data is purged: test-learner attempts, `afirst_ai_interaction_log`, `afirst_ai_escalation`, `afirst_microlearning_log`, learner profile rows and the test accounts' enrolments.
  - The purge is a separate production step. It needs the fellow's explicit go-ahead at the time and a full backup first.
- **Rationale:** avoids disrupting the current environment while the rebuild is developed locally. The purge keeps the baseline (Proposal §3.2, §3.6) free of synthetic records.
- **Alternatives:** purge now. Rejected by the fellow, so the old build can be demonstrated until beta.
- **Approver:** Fellow. The purge execution needs a fresh go-ahead.
- **Status:** Approved by the fellow. Purge **pending**.

## Platform robustness, packaging and scale (2026-11-04)

### D-14: Answers without a valid citation are withheld; audit harness built

- **Date:** 2026-11-04
- **Decision:**
  - If the model answers but cites no supplied passage, the assistant shows a refusal (`uncited`) instead. The model's text stays in the log for reviewers.
  - The learner's question is fenced in `<question>` tags in the prompt and must not change the rules (prompt-injection hardening).
  - A source that yields no passages cannot be approved. A repeated report on the same answer reuses the open escalation.
  - `blocks/afirst_assistant/cli/run_audit.php` implements the harness specified in `evaluation/README.md`. By default it deletes its own log rows, so audit traffic never mixes with learner data.
- **Rationale:** Plan §7 requires 100% traceability, and Prop §1.4 objective 1 requires "traceable citations on every response". Before this change an uncited answer was shown as answered. The Sprint 6 go/no-go (D-11) needs a harness.
- **Alternatives:** show uncited answers with a warning. Rejected: it breaks the objective.
- **Approver:** Fellow. **Pending: advisory team** (to note it).
- **Status:** Proposed.

### D-15: Docker packaging for any Moodle site

- **Date:** 2026-11-04
- **Decision:**
  - `deploy/docker/` builds one image, holding pinned Moodle `v5.0.11`, the plugin and the tools, with `init`, `web` and `cron` roles.
  - A compose stack adds PostgreSQL, Redis sessions and a Caddy load balancer. The web tier scales with `--scale web=N`.
  - Configuration comes only from the environment and Docker secrets.
- **Rationale:** the fellow asked for a dockerised platform that can scale and serve any course. The handover (Plan §11) and replication guide (Prop §3.10) need a reproducible deployment.
- **Alternatives:** keep installing the plugin into the existing VM only. That is still supported ([`DEPLOYMENT.md`](DEPLOYMENT.md)).
- **Open:** whether the production site at `10.215.70.14` moves into this stack, and when. That is a migration (backup, restore, DNS or IP change) needing the Africa CDC administrator and a window. It is not part of Sprint 6.
- **Approver:** Fellow. **Pending: Africa CDC server administrator** for any production use.
- **Status:** Proposed.

### D-16: Course-agnostic layout and onboarding tools

- **Date:** 2026-11-04
- **Decision:**
  - Each course's data lives in `courses/<key>/`. The pilot course is `courses/ds4h/`.
  - `generate_course_config.php` drafts the adaptive config from a live course.
  - `import_sources.php` bulk-loads approved texts.
  - The assistant's per-course index is cached in a Moodle application cache, purged on every source change.
- **Rationale:** scale to more courses without hand-copying cmids or re-reading every passage on each question.
- **Approver:** Fellow.
- **Status:** Proposed.

### D-17 (proposed, not implemented): cross-lingual retrieval

- **Date:** 2026-11-04
- **Issue:** retrieval is lexical (BM25). French or Portuguese questions about English sources share almost no terms with them, so they are refused before the model is called. The bias audit (Prop §3.9, 3 language groups) is expected to show unequal answer rates (DQ7).
- **Options:**
  1. Translate the question to the source language with the same AI provider before retrieval. This costs one extra call, only when retrieval finds nothing.
  2. Add an embedding index with a multilingual model.
  3. Accept the limitation and report it.
- **Needs:** the fellow's choice. Option 1 also needs D-10/Q4 clearance, because question text already goes to the provider.
- **Update 2026-11-04:** option 1 is implemented behind the site setting *Cross-lingual retrieval*, **off by default**. When it is on and a question finds no passage, the provider translates the question for searching only. The answer is still written from the passages, in the learner's language, and the translated query is logged (`retrievalquery`). The audit results show it in a `retrieval_query` column. Run the bias audit with it off and on, then decide.
- **Status:** Open (implemented, not enabled).

### D-18: READINESS layer brought into the fellowship as a first version

- **Date:** 2026-11-04
- **Decision:**
  - Build READINESS v1 (Project Plan §2.2, third strategy) instead of only the WP §13 handover specification.
  - Branching outbreak scenarios run as core Lesson activities, built from reviewed scenario files.
  - A course report (`report_afirst_readiness`) combines the scenario's domain scores, the ADAPTIVE knowledge checks and an optional supervisor rating into: ready for independent work, ready with supervision, or not yet ready.
  - Design and handover content: [`READINESS_SPEC.md`](READINESS_SPEC.md).
- **Rationale:** the fellow asked to develop the platform from BASIC through to READINESS. Core Lesson keeps the custom code small (D-04). Authored, reviewed scenarios keep the "no generated curriculum" principle (Prop §3.9).
- **Scope impact:** Plan §2.2 and WP §13 list READINESS as Phase 4 and out of scope. The pilot protocol (Prop §3.2) does not measure READINESS outcomes. Until the protocol and ethics cover it, READINESS results are `dev` or `beta` evidence only, not pilot findings. The pilot scenario `DS4H-RDY-01` is a draft until a subject-matter expert signs it off; the build script refuses draft scenarios without `--allow-draft`.
- **Alternatives:** handover specification only (the original plan). Kept as part of `READINESS_SPEC.md`.
- **Approver:** Fellow. **Pending: advisory team** (scope change) and the content owner (scenario sign-off).
- **Status:** Proposed. Parked until Gate 3 (D-19).

### D-19: Layers are built and released in sequence, with gates

- **Date:** 2026-11-04
- **Decision:**
  - The rebuild proceeds BASIC → ADAPTIVE → READINESS. A layer starts only after the previous one passes its gate. Gates and evidence: [`STAGE_GATES.md`](STAGE_GATES.md).
  - Existing code is kept. ADAPTIVE tooling (`course-setup/`) is not applied to any course until Gate 1 passes. READINESS v1 (`report/afirst_readiness/`, D-18) is parked: not deployed or piloted until Gate 3.
  - Gate 1 is the plan's BASIC go/no-go (D-11): accuracy ≥ 95% and 100% traceability on the 50-question audit, the bias audit, and an advisory team decision.
  - The Sprint 8 deployment is split: BASIC is deployed after Gate 1; ADAPTIVE is added before the Gate 2 beta.
- **Rationale:** the fellow's direction ("rebuild starting from the basic, adaptive and then readiness"). It matches the plan's sequence (Plan v3 §6: Sprints 1–5 BASIC, 6–8 ADAPTIVE) and avoids piloting layers whose foundation is unproven.
- **Alternatives:** restart from an empty repository; rebuild BASIC only from scratch. Both rejected by the fellow in favour of gating the existing code.
- **Approver:** Fellow (2026-11-04). **Pending: advisory team.**
- **Status:** Approved by the fellow.

### D-20: Answers are withheld unless their content is found in the cited passages

- **Date:** 2026-11-04
- **Decision:**
  - After the citation check (D-14), the assistant compares each answer with the passages it cites. It withholds the answer (refusal reason `unsupported`) when under 50% of its content words appear in those passages, or when it states a number found neither in them nor in the question. Whole numbers 0–10 are ignored.
  - The threshold is a site setting (*Support threshold*, default 0.5); the score is logged per answer (`supportscore`) and in the audit results.
  - With cross-lingual retrieval (D-17), only the number check applies.
- **Rationale:** the Gate 1 rehearsal (DE A-12) showed invented answers, including a cholera ORS dose, passing D-14 because they carried citation markers. Prop §1.2 and §2.2 require answers traceable to approved sources and protection from unsupported AI output. Calibrated on the rehearsal answers and re-run (DE A-13): out-of-scope answered 6 → 1, no anchored answer withheld.
- **Alternatives:** a higher retrieval threshold (rejected: out-of-scope scores overlap in-scope ones, see the threshold sweep); a second model call to judge support (more cost and latency, and a model judging a model; reconsider if the lexical check proves too strict with the cloud model).
- **Approver:** Fellow (2026-11-04). **Pending: advisory team** (with Gate 1).
- **Status:** Approved by the fellow. Plugin 0.4.0.

### D-21: Assistant as a floating panel, with context, follow-ups, local hybrid search and SCORM import

- **Date:** 2026-11-06
- **Decision (plugin 0.5.0):**
  - **Floating "Ask the course" button and panel** on every page of a course with approved sources, added through Moodle 5.0's output hook (the same mechanism as core's AI course assistance). No block has to be added; an existing block just opens the panel. Site setting *Show the assistant button on course pages* (on).
  - **Module context:** the panel knows the learner's current activity, boosts that module's passages (setting, ×1.5) and shows its **starter questions** (editable per source; DS4H set in `courses/ds4h/assistant_suggestions.json`, each one tested end to end).
  - **Progress:** a quick `find` call shows "Found in Module X. Writing the answer… (n s)" before the slower answer call. **Follow-ups:** a short or unmatched question is retried with the previous question; the conversation persists across pages in the browser tab.
  - **Hybrid retrieval:** optional meaning-based search with a local Ollama embedding model (`nomic-embed-text`), fused with BM25; a passage is grounded by keywords (≥ 1.0 on the demo site) or meaning (≥ 0.7). Runs on CPU by default so it does not evict the answering model from a small GPU. No cloud service.
  - **SCORM text import** from Articulate Rise packages (button on the sources page and CLI), as pending sources a teacher approves.
  - **Ratings** (helpful / not helpful) logged and shown in the review queue; a clear message when the provider's rate limit is reached; learner-facing strings in French, Portuguese and Arabic.
- **Rationale:** the fellow found the block hard to use ("must be interactive and have some kind of button") and asked for all recommended improvements. Local-only components keep to the decision to avoid cloud models.
- **Evidence (dev):** on the restored DS4H course with SCORM text, all 27 starter questions answered; follow-up answered from the right module; cholera dose and Director General traps declined. Similarity alone does not separate in- from out-of-scope questions (in 0.61–0.84, out 0.57–0.70), so the model decline and support check remain the safety layer (DE A-14).
- **Not done:** Moodle mobile app support (needs a separate mobile add-on).
- **Alternatives:** keep the block only (rejected: hard to find, needed per course); a cloud embedding API (rejected: cost and data leaving Africa CDC).
- **Approver:** Fellow (2026-11-06). **Pending: advisory team.**
- **Status:** Approved by the fellow. Plugin 0.5.0, dev-tested.

### D-22: Remediation below the course pass mark (70%), not 80%
- **Date:** 2026-11-06
- **Decision:** a Knowledge Check score **below 70%** opens the sub-module's review unit and then a retake. Fast-track stays at **90%** on a module diagnostic.
- **Rationale:** the course's own rule is "pass it (70% or higher) to continue", and every Knowledge Check has a 70% pass grade. A learner who passes at 70–79% would otherwise be sent to remediate a check the course says they passed. Supersedes the 80% value in D-09.
- **Alternatives:** 80% as planned (D-09): more learners get remediation, but it contradicts the course pass mark.
- **Approver:** Fellow (2026-11-06). **Pending: advisory team.**
- **Status:** Approved by the fellow. Applied on the dev site only.

### D-23: Four module diagnostics of 10 questions, instead of nine of three
- **Date:** 2026-11-06
- **Decision:** one optional diagnostic per course module (1–4), 10 questions each, from the course's own question bank: Module 1 is the existing Placement Test; Modules 2–4 use the 30 bank questions no quiz used yet. A score of ≥ 90% (9/10) opens all of that module's Knowledge Checks without its SCORM. Built by `course-setup/build_diagnostics.php` from `courses/ds4h/diagnostics_map.json`.
- **Rationale:** the restored course's Placement Test has 10 questions, all on Module 1, so the planned split of a 27-question test into nine 3-question diagnostics (D-09) is not possible here. A skip decided on 3 questions is also unreliable (one lucky guess is 33%). Ten questions per module keeps the decision sound and uses only existing, reviewed questions.
- **Cost:** fast-tracking is per module, not per sub-module (e.g. 2.1 and 2.2 together).
- **Alternatives:** nine sub-module tests of 2–7 questions (rejected: too few questions); Knowledge Checks as a test-out (rejected: the same questions would serve as pre- and post-test).
- **Approver:** Fellow (2026-11-06). **Pending: advisory team, content owner.**
- **Status:** Approved by the fellow. Built on the dev site.

### D-24: Review units extracted from the SCORM text, reviewed by the content owner
- **Date:** 2026-11-06
- **Decision:** the 9 remediation units ("Review: Module X.Y") are H5P activities built automatically from each module's own SCORM text by `course-setup/build_microlearning.php` (rules in `course-setup/microlearning.php`): learning objectives, key points (each course heading with the first sentences under it) and key-term cards (definition sentences). Every line is copied word for word; no model writes or paraphrases anything. They stay **hidden** until the content owner approves each one in `courses/ds4h/microlearning/REVIEW.md`. Each sub-module also gets a hidden retake (a copy of its Knowledge Check).
- **Rationale:** no H5P had been authored, Nolej needs a Pro subscription and manual work for nine units, and the pilot needs remediation content traceable to approved course text. Extraction keeps the content owner's wording and gives a reviewable sheet with line numbers.
- **Limitations:** a review repeats module text rather than teaching it a new way; extraction is rule-based, so depth varies (Module 2.2 has no key terms, 1.1 has nine); the retake uses the same questions as the Knowledge Check. The Nolej web app or Moodle's H5P editor remain the way to replace a unit the owner rejects. The plan's Python packager was not needed: packaging is in PHP so `selfcheck.php` can test it.
- **Alternatives:** Moodle Book/Page activities (rejected: deviates from the H5P choice, D-05); placeholders for the content team (rejected: leaves the route untestable).
- **Approver:** Fellow (2026-11-06). **Pending: content owner (Gate 2.3), advisory team.**
- **Status:** Built on the dev site, hidden from learners.

### D-25: Local open models only for the pilot; no cloud model
- **Date:** 2026-11-06
- **Decision:** the pilot answers with a **local open model through the core Ollama provider**, starting with `llama3.2` (3B), with `nomic-embed-text` embeddings, all on Africa CDC hardware. No cloud model and no cloud API key. The evaluation matrix (Plan §6) compares open models only (e.g. 3B vs 8B) on the same audit set.
- **Rationale:** cost (no per-token spend, so no cap to police) and data sovereignty: no question text leaves Africa CDC infrastructure (Prop §3.6). This was the plan's preferred option where hardware allows (Plan §5.4). The Gate 1 candidate run on the real course text (`courses/ds4h/evaluation/results/2026-11-06-gate1-ollama-llama3.2-3b/`) refused all 10 out-of-scope questions and answered 36 of 40 in-scope questions, all citing the expected module, so a small local model with the refusal and support safeguards reaches the safety bar in automatic measures.
- **Cost:** latency (median 14 s, p95 26 s on the fellow's laptop) and the need for a server, ideally with a GPU, at Africa CDC for the pilot. Accuracy still needs the reviewers' grading (Gate 1.1).
- **Alternatives:** cloud model with caps (D-10, rejected: cost and data leaving Africa CDC); Africa CDC's Microsoft 365 / Azure OpenAI tenancy (possible later, if IT approves; not needed for the pilot).
- **Approver:** Fellow (2026-11-06). **Pending: advisory team, Africa CDC IT (server capacity).**
- **Status:** Approved by the fellow. Supersedes D-10. Closes open question 4 unless the advisory team reopens it.

### D-26: Grounding thresholds set from the Gate 1 run: keyword 1.0, similarity 0.7
- **Date:** 2026-11-06
- **Decision:** keep the keyword threshold at **1.0** (default was 3.0) and the meaning-similarity threshold at **0.7**.
- **Rationale:** on the 50-item audit (real course text, 3B model) no out-of-scope question was answered at any threshold: the model's NOT_IN_COURSE decline and the support check refused all 10. Raising the keyword threshold only loses in-scope answers (one from 4.5, six at 8.0). Similarity overlaps between in-scope (min 0.63) and out-of-scope (max 0.72) questions, so it cannot be a safety filter either. The thresholds are a cheap pre-filter for questions with no course overlap at all; safety is the decline plus the support check (D-20). Gate 1.6.
- **Re-check:** after the reviewers re-anchor and sign off the audit set, and for any new model.
- **Approver:** Fellow (2026-11-06). **Pending: advisory team.**
- **Status:** Approved by the fellow. Already the live setting on the dev site.

### D-27: Cross-lingual answers checked by back-translation; deterministic model settings
- **Date:** 2026-11-06
- **Decision:**
  - **Cross-lingual retrieval on** for the pilot (D-17 option 1).
  - **Language-aware support check** (plugin 0.5.1): the word check always runs; an answer in another language than the sources is checked through an English back-translation (never shown); numbers are checked on the answer itself, and module numbers from the cited titles are allowed.
  - **Provider temperature 0 with a fixed seed** (core Ollama provider, `modelextraparams`), so the same question gets the same answer and audits are repeatable.
- **Rationale:** the Gate 1 bias run gave French and Portuguese learners 0 of 12 answers; with retrieval on but the old check, 6 of 12; with this design, **18 of 18 bias items answered** and nothing out of scope in any language. At temperature 0.2 one out-of-scope question slipped through on one run (AUD-049); at temperature 0 two full audit runs gave identical outcomes with 0 of 10 out-of-scope answered and 37 of 40 in-scope answered, all citing the expected module (`courses/ds4h/evaluation/results/2026-11-06-gate1-ollama-llama3.2-3b/README.md`). Equity of access across the pilot's languages is a protocol commitment (Prop §3.9).
- **Cost:** one extra model call for a non-English answer that fails the direct word check (about 5–10 s more on the laptop).
- **Alternatives:** answer in English then translate for the learner (rejected: the learner would see an unchecked translation); keep cross-lingual off (rejected: no answers for French and Portuguese learners).
- **Approver:** Fellow (2026-11-06). **Pending: advisory team (open questions 12 and 19), external bias reviewer.**
- **Status:** Approved by the fellow. On the dev site; settings to repeat in production.

### D-28: Deploy BASIC to production before Gate 1, not visible to learners
- **Date:** 2026-11-11
- **Decision:** Install the course assistant (plugin 0.5.1) on the production site now, configured and tested by staff, but not added to any course page that learners use until Gate 1 passes. This departs from D-19 (deploy only after the gate) for the install step only.
- **Rationale:** the production VM became reachable again on 2026-11-11 after a long outage. Installing now lets the fellow test the assistant against the real site, model server and course before the Gate 1 decision, so Stage 1 can open without delay when the gate passes.
- **Safeguards:** server backup first (DEPLOYMENT §1); no learner sees the assistant before Gate 1; no pilot or learner data collected; rollback by uninstalling the plugin (§8).
- **Found at deployment:** the production Ollama API (port 11434) answers from the office network without authentication and holds unexplained models (`p1`–`p7`, `probe_i034`). It must be restricted to the Moodle server (DEPLOYMENT §3.1) before any learner use.
- **Approver:** Fellow (2026-11-11). **Pending:** advisory team to note the change at the next Friday review.
- **Status:** In progress.

### D-29: Pilot study instruments built in Moodle, hidden until approved
- **Date:** 2026-11-12
- **Decision:** The pre-post study instruments (Prop §3.2, §3.6, §3.7) are built with core activities by `course-setup/build_pilot_instruments.php` from `courses/ds4h/pilot/pilot_instruments.json`, all hidden: an information sheet (Page, draft text with placeholders for the ethics reference, contacts and retention), a consent Choice (answer can be changed, which withdraws), a starting questionnaire (confidence, connection, device), a baseline and an identical endline test of 18 questions, and mid- and end-of-pilot questionnaires (NPS, confidence, assistant use and trust, review units, connection, three open questions). Tests and questionnaires open only after the consent answer; tests weigh 0 in the course total and never show the right answers.
- **Provisional item set:** the 18 test questions are the first two of each of the 9 Knowledge Checks, so learners meet them again during the course. This inflates endline scores (practice effect) and must be confirmed or replaced by a subject-matter expert with a dedicated parallel set before the beta.
- **Rationale:** the pilot cannot measure comprehension, confidence or experience without these, and building them now lets the advisors and the ethics committee review the real activities, not a description.
- **Approver:** Fellow (2026-11-12). **Pending:** advisory team (instruments and item set), ethics committee (information sheet and consent wording).
- **Status:** Built on dev course 4, verified with a test learner. Not on production.

### D-30: Learners are told when a result opens something (feedback loop, OODA "act")
- **Date:** 2026-11-20
- **Decision:** A new local plugin, `local_afirst_loop` 0.1.0, closes the "act" step of the adaptive loop (OODA design note, advisory reviews of 6 and 13 November). When a quiz is graded or an activity completed, it reads Moodle's own restrict-access conditions, finds activities that depend on it and have just opened for that learner, and sends one notification saying what opened and why (rules R1 fast-track, R2 review, R3 retake, R4 opened by study). A retake still below 70% alerts the course's teachers (R7). Each change is announced once. It is switched on per course in the plugin settings.
- **Rationale:** unlocks were silent; learners had to notice them. The rules stay in restrict access (one source of truth), so the plugin works for any course configured by `apply_course_config.php` without a second rule set.
- **Not yet:** assistant signals (R5, R6, R10), inactivity (R8), slow connection (R9) and the teacher digest; message wording to be reviewed by the content owner and translated.
- **Approver:** Fellow (2026-11-20). **Pending:** advisory team (design note questions).
- **Status:** Built and tested on dev course 4 (demo learners: R1, R2, R3, R4 and R7 messages verified). Not on production.

### D-31: Assistant signals feed the adaptive loop; early review through Moodle groups
- **Date:** 2026-11-20
- **Decision:** Step 2 of the OODA design note.
  - The course assistant (block 0.5.2) raises Moodle events for every question (answered or declined, with the reason and module), every rating and every report. The events carry counts, reasons and module codes, never question text.
  - **R5 early review** (`local_afirst_loop` 0.2.0): when a learner has asked 3 or more questions about one sub-module in 7 days, or 2 of them could not be supported by the course text, before taking its Knowledge Check, the learner joins that module's "Early review" group and is told. The review unit's access rule is now *Knowledge Check below 70% OR member of the early-review group* (`course_config.json` `"early_review": true`; groups created by `apply_course_config.php`).
  - **R6 trust check:** a learner who marks 2 or more answers as not helpful is flagged once to the course's teachers.
  - Thresholds are plugin settings, to be set by the advisory team and checked against beta data.
- **Rationale:** the assistant data were collected but unused (advisory review 13 Nov, DE A-19). Groups are a core Moodle feature, so the early-review route needs no custom access code and teachers can see who was offered a review. Assistant signals only offer help: access to assessment still depends on quiz results.
- **Not yet:** R8 inactivity, R9 slow connection, R10 content-gap threshold, the teacher digest.
- **Approver:** Fellow (2026-11-20). **Pending:** advisory team (thresholds; design note questions 2 and 3).
- **Status:** Built and tested on dev course 4 with the real assistant (newlearner: three Module 2.1 questions opened Review 2.1 with a message; two not-helpful ratings alerted teacher1). Not on production.

### D-32: Inactivity nudge (R8) and weekly teacher digest
- **Date:** 2026-11-20
- **Decision:** Step 3 of the OODA design note, in `local_afirst_loop` 0.3.0, as two scheduled tasks.
  - **R8, daily (06:15):** a learner who has started the course and has had no activity for 14 days (setting) gets one message naming the last activity they can see, with a link. "Activity" is the latest of a course visit, a completion, a quiz attempt or a question to the assistant. When the learner comes back, the nudge resets, so a later stall is nudged again. Learners who never started are not nudged.
  - **Weekly digest, Monday 06:30:** each teacher gets one message for the past week: fast-tracked learners, learners sent to a review unit, early-review offers, learners still below the pass mark after the retake, stalled learners, reported answers (new and open) and assistant use (questions, declines, the three modules with most questions).
- **Rationale:** closes the "act" step for teachers (design note question 5 proposes weekly) and for learners who drift away, using only data Moodle and the assistant already record.
- **Safeguards:** a nudge never points to an activity hidden from the learner (found in testing: the hidden pilot test and the readiness Lesson were named before the fix). The digest names learners only to their own course's teachers.
- **Approver:** Fellow (2026-11-20). **Pending:** advisory team (inactivity period, digest rhythm).
- **Status:** Built and tested on dev course 4 (nudge simulated 15 days ahead for all test learners; digest sent to teacher1). Not on production.

### D-33: Slow-connection offer (R9) and content-gap alert (R10)
- **Date:** 2026-11-20
- **Decision:** The last two rules of the OODA design note, in `local_afirst_loop` 0.4.0.
  - **R9:** when the median connection speed reported over a learner's last 5 questions to the assistant is below 1 Mbps (setting; browsers that report no speed are ignored, at least 3 readings needed), the learner is offered the review unit of the module they are in, once per course, through the same early-review group, with a message saying why.
  - **R10:** when 3 or more different learners ask the same question (compared word for word after removing case and punctuation) and the assistant declines it for any reason except an error or the rate limit, the course reviewers get one message with the question text and the count, no names, linking to the assistant's unanswered questions.
- **Rationale:** R9 serves the protocol's equity commitment for low-bandwidth learners (Prop §3.9; the assistant already records connection type and speed). R10 turns the unanswered-question log into an alert, the developmental evaluation finding of 6 November (A-18: courses need a glossary).
- **Found in testing:** an off-topic question was declined as "unsupported" (the model tried; the support check withheld it), so the first R10 rule, which counted only no-match and model-declined refusals, missed it. All refusals except errors and rate limits now count.
- **Limits:** the question comparison is exact after normalisation, so differently worded versions of one question are counted separately; the connection speed comes from the browser's own estimate (Chrome, Edge), not a measurement.
- **Approver:** Fellow (2026-11-20). **Pending:** advisory team (thresholds).
- **Status:** Built and tested on dev course 4 with the real assistant. Not on production.

### D-34: Learners see their own readiness result ("My readiness")
- **Date:** 2026-11-20
- **Decision:** `report_afirst_readiness` 0.2.0.
  - A **"My readiness"** page for learners (new capability `viewown`, students by default; linked in the course menu once a scenario is visible to them): their result, their score in each of the five areas against the two bars, a plain-language explanation, the course modules to revisit for each weak area (from the domain's competencies), Knowledge Checks below the bar with links, a critical-choice notice, and the statement that the result supports, not replaces, the supervisor's judgement (and is for practice while the scenario is a draft).
  - When a learner **finishes the scenario**, Moodle tells them their result and links to the page (event `lesson_ended`).
- **Rationale:** in the Phase 3 walkthrough the learner saw only a Lesson score; the result existed only on the teacher's report (DE A-26). An assessment whose outcome the learner cannot see is not part of a learning loop (same finding as Phase 2, A-19, D-30).
- **Approver:** Fellow (2026-11-20). **Pending:** advisory team and the scenario expert (wording of the learner messages).
- **Status:** Built and tested on dev course 4 (replay through the Lesson web service: the learner was told "Not yet ready" after a critical choice). Not on production.

### D-35: Claude added as a comparison model through Africa CDC's Anthropic account (evaluation only)
- **Date:** 2026-12-03
- **Decision:**
  - Build a Moodle AI provider for the Anthropic Messages API (`aiprovider_anthropic` 0.1.0: API-key setting, Generate text only, temperature 0 by default, a connection check that never prints the key), so that the Gate 1 audit and bias sets can be run on Claude Haiku 5.5 and Sonnet 5.5 beside the local Llama 3.2 3B (Gate 1.5 model matrix; advisory suggestion of 13 November).
  - Request an API workspace, key and spending limit under Africa CDC's existing Anthropic enterprise account (e-mail to the account administrator, 2 December), covering **evaluation on test questions only: no learner data**.
  - D-25 (local models only for the pilot) **stands** until the advisory team decides with the comparison results. Using Claude with learners would also need the information sheet's statement that questions are not sent to an outside AI company to change, an updated consent and ethics confirmation.
- **Key handling:** typed by an administrator into Moodle's provider settings on Africa CDC infrastructure only. On 3 December a token was pasted into the working chat; it was not used or stored, and the fellow was asked to revoke it (see DE A-28).
- **Approver:** Fellow (2026-12-03). **Pending:** API workspace from the account administrator; advisory decision after the comparison.
- **Status:** Provider built and tested on dev with a mocked API (4 tests); waiting for the key.

### D-36: Production course replaced with the dev build; phases switched on one at a time
- **Date:** 2026-12-03 (restore), 2026-12-04 (phases)
- **Decision:** Replace the content of the production course "Data Science for Health" (id 2) with the dev course backup (no user data; review units, retakes, pilot instruments and the readiness Lesson hidden), instead of restoring a second staff-only copy beside it. Then switch the layers on in order, BASIC → ADAPTIVE → READINESS, each checked before the next.
- **Rationale:** course 2 had only five manager enrolments, none of whom had opened it, so no learner data was at risk; one course avoids two diverging copies. The dev build is the version tested end to end.
- **Restore (2026-12-03):** "Delete the contents of this course and then restore", roles and enrolments kept, groups not kept, course settings not overwritten. Result: 63 activities, the A-FIRST assistant block (the earlier `ollama_chat` block is gone), Phase 2 and 3 items hidden. Course visibility set to Hide.
- **Phase 1, BASIC (2026-12-04):** the text of the 9 SCORM modules imported and approved as sources (198 passages). Moodle's AI policy accepted for the admin account. Smoke test: "What is data governance?" answered from Module 1.2 with citations; an off-topic question refused and recorded as a content gap. **Latency about 2 minutes per answer:** the server has no GPU and Llama 3.2 3B runs on 16 CPU cores, shared with other processes. Acceptable for staff testing; to be measured under load before learners join (Gate 1 latency criterion).
- **Phase 2, ADAPTIVE (2026-12-04):** assistant block upgraded 0.5.1 → 0.5.2 (assistant events) and `local_afirst_loop` 0.4.0 installed, enabled for course 2 with the dev defaults. The restored rules checked: each Knowledge Check opens on its SCORM completion or its module test (Placement Test for Module 1, the Module 2–4 diagnostics for the rest). Review units and retakes stay hidden until the content owner approves them (Gate 2.3).
- **Phase 3, READINESS (2026-12-04):** `report_afirst_readiness` installed and upgraded to 0.3.0, which adds **Link a restored scenario** (`link.php`): a backup carries the scenario Lesson but not the report's record, and a restore renumbers the Lesson answers, so the page re-links them by page title and answer text and refuses a Lesson that no longer matches the file. Linked DS4H-RDY-01 v0.1 (draft) with the 9 Knowledge Checks; the Lesson stays hidden.
- **Notes:**
  - The backup was made on Moodle 5.0.11 (dev) and restored on 5.0.8+ (production); Moodle warned but the 5.0 backup format is the same. Upgrade production to a current 5.0 release before learners join.
  - `localhost` and `127.0.0.0/8` stay out of the cURL blocked hosts: the Ollama provider calls `http://127.0.0.1:11434`, so blocking them would stop the assistant. Port 8099, opened for a restore route that was not used, is closed again.
- **Pending:** load and latency check; content-owner approval of review units and the scenario; course visible and learners enrolled only after Gate 1.
- **Approver:** Fellow (2026-12-03/04).
- **Status:** Done on production (staff only).

### D-nn: Title
- **Date:** YYYY-MM-DD
- **Decision:**
- **Rationale:** (cite Proposal or Plan § numbers)
- **Alternatives:**
- **Approver:** Fellow | pending: advisory team | <name, date>
- **Status:** Proposed | Approved | Superseded by D-nn | Reopened
```
