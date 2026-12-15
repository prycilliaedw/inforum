# Schema notes and implementation safeguards

- Migration files are ordered by dependency and create the 53 planned domain tables.
- `room_reservations` uses three nullable owner foreign keys; its CHECK constraint requires exactly one owner.
- `announcement_targets` uses explicit nullable foreign keys rather than a polymorphic relationship; its CHECK constraint validates target type.
- Cross-table rules still need Laravel validation/services: user role correctness, project member min/max, representative membership, assignment scope, schedule conflict detection, queue session consistency, and Super Admin/Admin account singleton rules.
- Queue allocation stores `queue_session_id` to support unique queue numbers per session. The service layer must verify that it matches the session on the referenced queue request.
- Schedule occurrences store actual timestamps; recurrence series store weekly patterns.
- Reservation rows do not duplicate schedule timestamps. Conflict checks must join the owning occurrence/schedule.
- MySQL enforced CHECK constraints require MySQL 8.0.16 or newer.
- Review and test all migrations on the exact MySQL version used by the team before building the UI.
