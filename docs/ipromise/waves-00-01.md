# Wave 00–01 — Brand, trust and everyday experience
Depends on current main only. Master: docs/ipromise/master-plan.md.
## W00 tasks
- [x] Adopt iPromise in initial application config, env example, landing/legal copy and landing assertion (initial patch, not full brand audit).
- [ ] Sweep all user-visible surfaces including metadata, notifications, staff, export labels, localized copy, favicon/wordmark; keep internal domain names/routes/DB and existing visual mark until design approved; trademark/domain verification before public launch.
- [ ] Correct current landing's privacy/continuity claims to match capability; don't imply future access without a mechanism.
- [ ] Write targeted tests for recipient-facing direction in RecordShareView, default share expiry and recipient identity/scope, historical payment date in Show::recordPartial, netting direction (Ahmad owes profile 500 and profile owes Farid 500 -> Ahmad pays Farid only after consent), record visibility and profile owner access, scoped disputes and stale material changes.
- [ ] Implement explicit Only me vs workspace/shared agreement access; audit list, exposure, plans, reminders, export, evidence, staff support, caching and API; prevent cross-tenant leaks, private data in notification/email preview.
- [ ] Use named payer/payee, version immutable material terms and accepted snapshots, separate disputed/pending/confirmed/paused/settled lifecycle from verification; design recipient-bound expiring links and scoped disputes with full implementation in W03. No unverified material changes masquerade as accepted.
- [ ] Add actual payment date input, local date validation, exact correction history; prevent incorrect netting and unauthorized cross-party transfer. Preserve exact money/quantity semantics.
- [ ] Establish global core: country/locale/timezone/currency/precision, language fallbacks, independent ethical preferences, local adapters; document privacy/threat model and data migration safety; maintain PostgreSQL 19 and existing architecture enforcement.
## W01 tasks
- [ ] Route signed-in home to Today dashboard, not record list; prioritize due actions, totals by currency, outstanding/uncertain/disputed, incoming proposals, returns and repayments, clear optional capacity; distinguish cash from receivable.
- [ ] Mobile navigation Today/Promises/Add/People/Plan; desktop equivalent; move imports/FX/API tokens to secondary settings; keep accessible navigation, balance masking and privacy.
- [ ] Goal-based onboarding: owe, owed, shared, items, family; skip all optional steps and get first meaningful record. Default Only me unless explicit workspace context/consent.
- [ ] Quick structured capture: direction, who, amount/item/commitment, optional date/note; templates for money, items, time, entrusted funds, commitments; type-safe progressive fields; preserve drafts, no forced setup. Target <10s in measured usability test.
- [ ] Decompose Show.php and Blade into cohesive focused sections without duplicated actions; summary with primary Record payment/receive, Message, Resolve; expandable timeline/evidence/terms/instalments/shares/guarantors/advanced settings; complete existing feature parity and route tests.
- [ ] Relationship workspace: gross payables/receivables, net difference not settlement, balances/uncertainty, outstanding promises, timeline, statement, payment/message action, private notes, search/filter.
- [ ] Empty/loading/error/retry states, keyboard/screen-reader, mobile viewport, reduced motion, bilingual copy; test common tasks with users incl elderly/low literacy.
## Acceptance
No wrong-direction or stale accepted agreements, cross-profile/owner privacy leaks, unconsented offsets or misleading claims; correct historical date and exact balance; supported product behavior uses only canonical routes/actions. First record and dashboard/relationship/detail flows work on phone and desktop in EN/MS; all tests and exact-head CI green, attach measurements not claims.
## Progress ledger
Initial brand patch only. Everything unchecked is authorized remaining work. No code completion claim; run CI before checking off verified. Follow master invariants, verification and completion rules. W02+ dependent on this PR.

## Mandatory clean-cut gate (all waves, no exceptions)

- [ ] No backward compatibility: replace the superseded contract in the same change; no aliases, shims, dual reads/writes, old endpoints, old payload readers, version bridges, compatibility adapters or fallback branches for obsolete behavior. Update every caller, consumer, fixture and test to the canonical contract.
- [ ] No legacy and no leftovers: remove superseded classes, files, routes, views, assets, config/env keys, translations, jobs, commands, schema objects, dependencies, dead branches, stale docs and obsolete tests. One canonical implementation per responsibility; keep only currently supported product behavior, not its previous implementation.
- [ ] No backfill: existing-table schema changes belong directly in the original creating migration; consolidate historical alter/drop/rename/repair migrations into canonical creation definitions and delete obsolete migration files. Create new migrations only for genuinely new tables. No transitional schema, data conversion scripts, silent data repair or upgrade-only paths.
- [ ] Verify fresh PostgreSQL 19 migrate/seed and the complete exact-head CI; audit the resulting schema, source tree, callers, tests and documentation for obsolete names/paths and duplicate responsibilities. Record the actual removed paths and commands/results in the PR. A green CI alone is insufficient. Do not merge while any scoped violation remains.
- [ ] A clean cut does not authorize destruction of actual user records or production resets. Use disposable environments for fresh-schema verification; if deployment/data preservation conflicts with the clean-cut contract, disclose the blocker and keep the PR unmerged rather than adding a compatibility layer or backfill. Legitimate current-format user export/restore, immutable ledger corrections, business audit history, and the iPromise Legacy continuity feature are product functionality, not obsolete compatibility mechanisms.

This is a binding acceptance criterion for every PR in W00–11, not a final-wave cleanup task.

**Wave-specific audit:** Audit and consolidate the existing migration chain, including `2026_09_06_091633_remove_abandoned_promise_tracker_schema.php` (conditional schema repairs and status backfill), `2026_09_06_200000_remove_returned_from_quantity_subjects_table.php` (superseded column), and `2026_09_06_190000_add_abilities_to_api_tokens_table.php` (existing-table alteration), plus every other historical migration. Verify actual deployment status before destructive operations. Remove superseded capture/detail/share implementations and stale branding; do not retain old routes or visibility contracts solely for compatibility.
