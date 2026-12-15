# INFORUM relational ERD

This visual ERD consolidates the agreed business rules with the current Laravel
migration structure. It documents relationships and keys; it does not change
migrations or database data.

The diagrams cover the **53 domain tables**. `sessions` is an additional
Laravel infrastructure table and is not included in that domain-table count.
The relationship labels show foreign-key ownership: `||` is exactly one,
`o|` is zero or one, and `o{` is zero or many.

## A. Authentication and assignments

```mermaid
erDiagram
    ROLES {
        bigint id PK
        string name UK
    }
    USERS {
        bigint id PK
        bigint role_id FK
        string username UK
        string email UK
    }
    ASSIGNMENT_TYPES {
        bigint id PK
        string code UK
    }
    ACADEMIC_PERIODS {
        bigint id PK
    }
    USER_ASSIGNMENTS {
        bigint id PK
        bigint user_id FK
        bigint assignment_type_id FK
        bigint academic_period_id FK
    }

    ROLES ||--o{ USERS : has
    USERS ||--o{ USER_ASSIGNMENTS : receives
    ASSIGNMENT_TYPES ||--o{ USER_ASSIGNMENTS : defines
    ACADEMIC_PERIODS o|--o{ USER_ASSIGNMENTS : scopes
```

Additional assignments (Kaprodi, Kepala Lab, Komti, and Asdos) are represented
by `user_assignments`; they are not separate account roles.

## B. Academic master data

```mermaid
erDiagram
    ACADEMIC_PERIODS {
        bigint id PK
    }
    COHORTS {
        bigint id PK
        smallint year UK
    }
    CLASS_SECTIONS {
        bigint id PK
        bigint cohort_id FK
    }
    PRACTICAL_GROUPS {
        bigint id PK
        bigint cohort_id FK
    }
    USERS {
        bigint id PK
    }
    STUDENT_ACADEMIC_RECORDS {
        bigint id PK
        bigint student_id FK
        bigint academic_period_id FK
        bigint cohort_id FK
        bigint class_section_id FK
        bigint practical_group_id FK
    }
    COURSES {
        bigint id PK
        string code UK
    }
    COURSE_OFFERINGS {
        bigint id PK
        bigint course_id FK
        bigint academic_period_id FK
        bigint class_section_id FK
    }
    COURSE_INSTRUCTORS {
        bigint id PK
        bigint course_offering_id FK
        bigint lecturer_id FK
    }

    COHORTS ||--o{ CLASS_SECTIONS : contains
    COHORTS ||--o{ PRACTICAL_GROUPS : contains
    USERS ||--o{ STUDENT_ACADEMIC_RECORDS : student
    ACADEMIC_PERIODS ||--o{ STUDENT_ACADEMIC_RECORDS : records
    COHORTS ||--o{ STUDENT_ACADEMIC_RECORDS : places
    CLASS_SECTIONS o|--o{ STUDENT_ACADEMIC_RECORDS : section
    PRACTICAL_GROUPS o|--o{ STUDENT_ACADEMIC_RECORDS : practical_group
    COURSES ||--o{ COURSE_OFFERINGS : offered_as
    ACADEMIC_PERIODS ||--o{ COURSE_OFFERINGS : schedules
    CLASS_SECTIONS o|--o{ COURSE_OFFERINGS : section
    COURSE_OFFERINGS ||--o{ COURSE_INSTRUCTORS : staffed_by
    USERS ||--o{ COURSE_INSTRUCTORS : lecturer
```

`student_academic_records` is unique by `(student_id, academic_period_id)`.
Class-section and practical-group placement are nullable.

## C. Academic assignments and projects

```mermaid
erDiagram
    USERS {
        bigint id PK
    }
    ACADEMIC_PERIODS {
        bigint id PK
    }
    CLASS_SECTIONS {
        bigint id PK
    }
    CLASS_COMMITTEES {
        bigint id PK
        bigint class_section_id FK
        bigint academic_period_id FK
        bigint student_id FK
    }
    COURSE_OFFERINGS {
        bigint id PK
    }
    PRACTICAL_OFFERINGS {
        bigint id PK
        bigint course_offering_id FK
    }
    PRACTICAL_GROUPS {
        bigint id PK
    }
    PRACTICAL_GROUP_ASSIGNMENTS {
        bigint id PK
        bigint practical_offering_id FK
        bigint practical_group_id FK
    }
    PRACTICAL_ASSISTANTS {
        bigint id PK
        bigint practical_offering_id FK
        bigint assistant_id FK
    }
    PROJECT_TYPES {
        bigint id PK
    }
    PROJECT_ASSIGNMENTS {
        bigint id PK
        bigint project_type_id FK
        bigint academic_period_id FK
    }
    PROJECT_ASSIGNMENT_MEMBERS {
        bigint id PK
        bigint project_assignment_id FK
        bigint student_id FK
    }
    PROJECT_SUPERVISORS {
        bigint id PK
        bigint project_assignment_id FK
        bigint lecturer_id FK
    }

    CLASS_SECTIONS ||--o{ CLASS_COMMITTEES : appoints
    ACADEMIC_PERIODS ||--o{ CLASS_COMMITTEES : scopes
    USERS ||--o{ CLASS_COMMITTEES : student
    COURSE_OFFERINGS ||--o{ PRACTICAL_OFFERINGS : has
    PRACTICAL_OFFERINGS ||--o{ PRACTICAL_GROUP_ASSIGNMENTS : groups
    PRACTICAL_GROUPS ||--o{ PRACTICAL_GROUP_ASSIGNMENTS : assigned_to
    PRACTICAL_OFFERINGS ||--o{ PRACTICAL_ASSISTANTS : staffed_by
    USERS ||--o{ PRACTICAL_ASSISTANTS : assistant
    PROJECT_TYPES ||--o{ PROJECT_ASSIGNMENTS : categorizes
    ACADEMIC_PERIODS ||--o{ PROJECT_ASSIGNMENTS : scopes
    PROJECT_ASSIGNMENTS ||--o{ PROJECT_ASSIGNMENT_MEMBERS : includes
    USERS ||--o{ PROJECT_ASSIGNMENT_MEMBERS : student
    PROJECT_ASSIGNMENTS ||--o{ PROJECT_SUPERVISORS : supervised_by
    USERS ||--o{ PROJECT_SUPERVISORS : lecturer
```

Project member counts and role correctness are service-level validations, not
cross-row database constraints. The member, supervisor, practical-group, and
assistant join tables have composite unique constraints to prevent duplicate
links.

## D. Schedules, rooms, and schedule history

```mermaid
erDiagram
    COURSE_OFFERINGS {
        bigint id PK
    }
    COURSE_INSTRUCTORS {
        bigint id PK
    }
    CLASS_COMMITTEES {
        bigint id PK
    }
    PRACTICAL_OFFERINGS {
        bigint id PK
    }
    PRACTICAL_GROUP_ASSIGNMENTS {
        bigint id PK
    }
    PRACTICAL_ASSISTANTS {
        bigint id PK
    }
    USERS {
        bigint id PK
    }
    CLASS_SCHEDULE_SERIES {
        bigint id PK
        bigint course_offering_id FK
        bigint course_instructor_id FK
        bigint class_committee_id FK
        bigint created_by FK
    }
    CLASS_SCHEDULE_OCCURRENCES {
        bigint id PK
        bigint class_schedule_series_id FK
    }
    PRACTICAL_SCHEDULE_SERIES {
        bigint id PK
        bigint practical_offering_id FK
        bigint practical_group_assignment_id FK
        bigint practical_assistant_id FK
        bigint created_by FK
    }
    PRACTICAL_SCHEDULE_OCCURRENCES {
        bigint id PK
        bigint practical_schedule_series_id FK
    }
    ROOMS {
        bigint id PK
    }
    EXAM_SCHEDULES {
        bigint id PK
    }
    ROOM_RESERVATIONS {
        bigint id PK
        bigint room_id FK
        bigint class_schedule_occurrence_id FK
        bigint practical_schedule_occurrence_id FK
        bigint exam_schedule_id FK
        bigint created_by FK
    }
    CLASS_SCHEDULE_HISTORIES {
        bigint id PK
        bigint class_schedule_occurrence_id FK
        bigint changed_by FK
    }
    PRACTICAL_SCHEDULE_HISTORIES {
        bigint id PK
        bigint practical_schedule_occurrence_id FK
        bigint changed_by FK
    }

    COURSE_OFFERINGS ||--o{ CLASS_SCHEDULE_SERIES : offered_for
    COURSE_INSTRUCTORS ||--o{ CLASS_SCHEDULE_SERIES : taught_by
    CLASS_COMMITTEES ||--o{ CLASS_SCHEDULE_SERIES : class_scope
    USERS ||--o{ CLASS_SCHEDULE_SERIES : created_by
    CLASS_SCHEDULE_SERIES ||--o{ CLASS_SCHEDULE_OCCURRENCES : generates
    PRACTICAL_OFFERINGS ||--o{ PRACTICAL_SCHEDULE_SERIES : offered_for
    PRACTICAL_GROUP_ASSIGNMENTS ||--o{ PRACTICAL_SCHEDULE_SERIES : group_scope
    PRACTICAL_ASSISTANTS ||--o{ PRACTICAL_SCHEDULE_SERIES : handled_by
    USERS ||--o{ PRACTICAL_SCHEDULE_SERIES : created_by
    PRACTICAL_SCHEDULE_SERIES ||--o{ PRACTICAL_SCHEDULE_OCCURRENCES : generates
    ROOMS ||--o{ ROOM_RESERVATIONS : reserved
    USERS ||--o{ ROOM_RESERVATIONS : created_by
    CLASS_SCHEDULE_OCCURRENCES ||--o| ROOM_RESERVATIONS : room_owner
    PRACTICAL_SCHEDULE_OCCURRENCES ||--o| ROOM_RESERVATIONS : room_owner
    EXAM_SCHEDULES ||--o| ROOM_RESERVATIONS : room_owner
    CLASS_SCHEDULE_OCCURRENCES ||--o{ CLASS_SCHEDULE_HISTORIES : history
    USERS ||--o{ CLASS_SCHEDULE_HISTORIES : changed_by
    PRACTICAL_SCHEDULE_OCCURRENCES ||--o{ PRACTICAL_SCHEDULE_HISTORIES : history
    USERS ||--o{ PRACTICAL_SCHEDULE_HISTORIES : changed_by
```

Series store recurring weekly patterns; occurrences store actual start/end
timestamps and can be changed independently. `room_reservations` owns the
nullable schedule foreign keys, avoiding circular foreign keys. A CHECK
constraint requires exactly one of its three owner columns. Each owner FK is
unique, so an occurrence or exam schedule has at most one reservation.

## E. Queue and supervision

```mermaid
erDiagram
    USERS {
        bigint id PK
    }
    PROJECT_TYPES {
        bigint id PK
    }
    PROJECT_ASSIGNMENTS {
        bigint id PK
    }
    QUEUE_SESSIONS {
        bigint id PK
        bigint lecturer_id FK
        bigint project_type_id FK
        bigint created_by FK
    }
    QUEUE_REQUESTS {
        bigint id PK
        bigint queue_session_id FK
        bigint student_id FK
        bigint project_assignment_id FK
    }
    QUEUE_ALLOCATIONS {
        bigint id PK
        bigint queue_request_id FK
        bigint queue_session_id FK
        bigint assigned_by FK
    }
    QUEUE_STATUS_HISTORIES {
        bigint id PK
        bigint queue_request_id FK
        bigint changed_by FK
    }
    SUPERVISION_RECORDS {
        bigint id PK
        bigint project_assignment_id FK
        bigint queue_request_id FK
        bigint lecturer_id FK
    }
    SUPERVISION_RECORD_PARTICIPANTS {
        bigint id PK
        bigint supervision_record_id FK
        bigint student_id FK
    }
    SUPERVISION_VALIDATIONS {
        bigint id PK
        bigint supervision_record_id FK
        bigint lecturer_id FK
    }
    SUPERVISION_STUDENT_RESPONSES {
        bigint id PK
        bigint supervision_validation_id FK
        bigint student_id FK
    }
    SUPERVISION_DISCREPANCIES {
        bigint id PK
        bigint supervision_validation_id FK
        bigint reported_by FK
    }
    SUPERVISION_ADMIN_REVIEWS {
        bigint id PK
        bigint supervision_validation_id FK
        bigint admin_id FK
    }

    USERS ||--o{ QUEUE_SESSIONS : lecturer
    PROJECT_TYPES o|--o{ QUEUE_SESSIONS : project_type
    USERS ||--o{ QUEUE_SESSIONS : created_by
    QUEUE_SESSIONS ||--o{ QUEUE_REQUESTS : receives
    USERS ||--o{ QUEUE_REQUESTS : representative
    PROJECT_ASSIGNMENTS o|--o{ QUEUE_REQUESTS : group_request
    QUEUE_REQUESTS ||--o| QUEUE_ALLOCATIONS : allocated
    QUEUE_SESSIONS ||--o{ QUEUE_ALLOCATIONS : numbers
    USERS ||--o{ QUEUE_ALLOCATIONS : assigned_by
    QUEUE_REQUESTS ||--o{ QUEUE_STATUS_HISTORIES : tracks
    USERS o|--o{ QUEUE_STATUS_HISTORIES : changed_by
    PROJECT_ASSIGNMENTS ||--o{ SUPERVISION_RECORDS : supervised
    QUEUE_REQUESTS o|--o{ SUPERVISION_RECORDS : originates
    USERS ||--o{ SUPERVISION_RECORDS : lecturer
    SUPERVISION_RECORDS ||--o{ SUPERVISION_RECORD_PARTICIPANTS : attendees
    USERS ||--o{ SUPERVISION_RECORD_PARTICIPANTS : student
    SUPERVISION_RECORDS ||--o{ SUPERVISION_VALIDATIONS : validated
    USERS ||--o{ SUPERVISION_VALIDATIONS : lecturer
    SUPERVISION_VALIDATIONS ||--o| SUPERVISION_STUDENT_RESPONSES : response
    USERS ||--o{ SUPERVISION_STUDENT_RESPONSES : representative
    SUPERVISION_VALIDATIONS ||--o{ SUPERVISION_DISCREPANCIES : disputed
    USERS ||--o{ SUPERVISION_DISCREPANCIES : reported_by
    SUPERVISION_VALIDATIONS ||--o{ SUPERVISION_ADMIN_REVIEWS : reviewed
    USERS ||--o{ SUPERVISION_ADMIN_REVIEWS : admin
```

One group queue request represents its project assignment and is registered by
one student representative. The number is unique within a queue session.
Supervision participants are recorded individually; the schema permits one
response per validation version. Membership of the representative in the
project, and consistency between a queue allocation and its request's session,
must be checked by the application.

## F. Administrative services and examinations

```mermaid
erDiagram
    USERS {
        bigint id PK
    }
    SERVICE_TYPES {
        bigint id PK
    }
    SERVICE_REQUESTS {
        bigint id PK
        bigint service_type_id FK
        bigint student_id FK
        bigint processed_by FK
    }
    PROJECT_ASSIGNMENTS {
        bigint id PK
    }
    EXAM_REGISTRATIONS {
        bigint id PK
        bigint project_assignment_id FK
        bigint documents_verified_by FK
    }
    EXAM_SCHEDULES {
        bigint id PK
        bigint exam_registration_id FK
        bigint created_by FK
    }
    EXAM_PARTICIPANTS {
        bigint id PK
        bigint exam_schedule_id FK
        bigint user_id FK
    }
    ROOMS {
        bigint id PK
    }
    ROOM_RESERVATIONS {
        bigint id PK
        bigint room_id FK
        bigint exam_schedule_id FK
        bigint created_by FK
    }

    SERVICE_TYPES ||--o{ SERVICE_REQUESTS : categorizes
    USERS ||--o{ SERVICE_REQUESTS : student
    USERS o|--o{ SERVICE_REQUESTS : processed_by
    PROJECT_ASSIGNMENTS ||--o{ EXAM_REGISTRATIONS : registers
    USERS o|--o{ EXAM_REGISTRATIONS : verifies
    EXAM_REGISTRATIONS ||--o{ EXAM_SCHEDULES : schedules
    USERS ||--o{ EXAM_SCHEDULES : created_by
    EXAM_SCHEDULES ||--o{ EXAM_PARTICIPANTS : includes
    USERS ||--o{ EXAM_PARTICIPANTS : participates
    ROOMS ||--o{ ROOM_RESERVATIONS : reserved
    USERS ||--o{ ROOM_RESERVATIONS : created_by
    EXAM_SCHEDULES ||--o| ROOM_RESERVATIONS : room_owner
```

`ROOM_RESERVATIONS` is repeated here to show its examination relationship; it
is the same table as in domain D.

## G. CMS, announcements, and notifications

```mermaid
erDiagram
    USERS {
        bigint id PK
    }
    CMS_PAGES {
        bigint id PK
        bigint updated_by FK
    }
    CMS_MEDIA {
        bigint id PK
        bigint uploaded_by FK
    }
    ANNOUNCEMENT_CATEGORIES {
        bigint id PK
    }
    ANNOUNCEMENTS {
        bigint id PK
        bigint announcement_category_id FK
        bigint created_by FK
    }
    ANNOUNCEMENT_TARGETS {
        bigint id PK
        bigint announcement_id FK
        bigint cohort_id FK
        bigint class_section_id FK
        bigint practical_group_id FK
        bigint project_assignment_id FK
        bigint student_id FK
    }
    ANNOUNCEMENT_READS {
        bigint id PK
        bigint announcement_id FK
        bigint user_id FK
    }
    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
    }
    COHORTS {
        bigint id PK
    }
    CLASS_SECTIONS {
        bigint id PK
    }
    PRACTICAL_GROUPS {
        bigint id PK
    }
    PROJECT_ASSIGNMENTS {
        bigint id PK
    }

    USERS o|--o{ CMS_PAGES : updated_by
    USERS ||--o{ CMS_MEDIA : uploaded_by
    ANNOUNCEMENT_CATEGORIES o|--o{ ANNOUNCEMENTS : categorizes
    USERS ||--o{ ANNOUNCEMENTS : created_by
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_TARGETS : targets
    COHORTS o|--o{ ANNOUNCEMENT_TARGETS : cohort
    CLASS_SECTIONS o|--o{ ANNOUNCEMENT_TARGETS : class_section
    PRACTICAL_GROUPS o|--o{ ANNOUNCEMENT_TARGETS : practical_group
    PROJECT_ASSIGNMENTS o|--o{ ANNOUNCEMENT_TARGETS : project
    USERS o|--o{ ANNOUNCEMENT_TARGETS : student
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_READS : read_receipts
    USERS ||--o{ ANNOUNCEMENT_READS : reader
    USERS ||--o{ NOTIFICATIONS : receives
```

The target CHECK constraint ensures `target_type` matches exactly one
corresponding target FK; `all_students` has no target FK set. The composite
unique key on `announcement_reads` prevents duplicate read receipts per user
and announcement.

## H. Audit and imports

```mermaid
erDiagram
    USERS {
        bigint id PK
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
    }
    IMPORT_BATCHES {
        bigint id PK
        bigint imported_by FK
    }
    IMPORT_ERRORS {
        bigint id PK
        bigint import_batch_id FK
    }

    USERS o|--o{ ACTIVITY_LOGS : actor
    USERS ||--o{ IMPORT_BATCHES : imported_by
    IMPORT_BATCHES ||--o{ IMPORT_ERRORS : contains
```

## Constraint and scope notes

- The domain-table count is `4 + 8 + 8 + 8 + 10 + 5 + 7 + 3 = 53`.
- `sessions` is an additive Laravel session-storage table outside that count.
- Confirmed MySQL CHECK constraints:
  - `room_reservations_exactly_one_owner`: exactly one of the class,
    practical, or examination owner FKs is set.
  - `announcement_targets_valid_target`: target type and nullable target FKs
    are consistent.
- Important composite uniqueness includes academic placement per student and
  period, project membership, project supervisors, queue registration and
  queue number per session, supervision participants and validation versions,
  and announcement reads.
- Project member limits, representative membership, schedule overlap,
  assignment scope, and queue allocation/session consistency are application
  validations. They are not represented as database-enforced ERD constraints.
- Occurrence and examination times are stored on their owning records;
  reservations do not duplicate time ranges. Detecting room conflicts requires
  application-level transactional checks.
- MySQL enforces CHECK constraints on versions 8.0.16 and later.
