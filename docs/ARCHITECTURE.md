Placement.pk Job and Application Tracker - Technical Design Document

Task ID: PK-FS-W1-02
Stack: PHP 8.3.38, Laravel 13, Inertia.js, Vue 3, Tailwind CSS, SQLite (local dev), MySQL 8 (production target)
Repository: placement-job-portal

1. Requirement Analysis (12 Business Modules):

User stories are mapped across Candidate, Employer, and Admin roles and marked as Mandatory (MVP) or Stretch.

1)Authentication and Accounts

Candidate, Employer, Admin: Register, log in, reset password, and manage session securely. [Mandatory]

Admin: Activate, suspend, or change user roles. [Mandatory]

2)Candidate Profiles and Resumes

Candidate: Update bio, headline, location, experience level, availability, and resume link or file. [Mandatory]

Employer: View candidate profiles for people who applied to my company's listings. [Mandatory]

3)Skills Taxonomy

Admin: Create, edit, and remove duplicate skill tags to keep search consistent. [Mandatory]

Candidate: Attach skills and proficiency levels to my profile. [Mandatory]

Employer: Tag required and preferred skills on each opportunity. [Mandatory]

4)Opportunity Listings

Employer: Create, edit, publish, pause, and close job or internship listings with deadlines and salary ranges. [Mandatory]

Candidate: Browse published opportunities with company info, skills, and deadlines. [Mandatory]

Admin: Approve, reject, or archive listings that break platform rules. [Mandatory]

5)Search and Filtering

Candidate: Filter published opportunities by keyword, location, job type, skill tags, and deadline. [Mandatory]

Employer and Admin: Search candidates by skill, location, and availability. [Stretch]

6)Applications

Candidate: Apply to an open opportunity with a resume and cover note, with duplicate applications blocked. [Mandatory]

Employer: View all applications submitted to my company's opportunities. [Mandatory]

7)Application Status Workflow and History

Employer: Move applications through statuses (submitted, screening, shortlisted, interview, offered, rejected) with an optional note. [Mandatory]

Candidate: See my current application status and full timestamped history. [Mandatory]

Admin: Ensure every status change is saved permanently in application_status_histories. [Mandatory]

8)Saved Jobs and Bookmarks

Candidate: Save opportunities and remove them later so I can review them before applying. [Stretch]

9)Notifications

Candidate: Get in-app or email alerts when my application status changes. [Mandatory]

Employer: Get alerts when a new application arrives for my listing. [Mandatory]

10)Interviews and Messaging

Employer and Candidate: Schedule interviews and send messages tied to a specific application. [Stretch]

11)Employer Company Management

Employer: Create and edit my company profile (name, industry, website, location). [Mandatory]

Admin: Verify or reject employer companies before their jobs go live. [Mandatory]

12)Admin Moderation, Analytics, and Audit Logs

Admin: View permanent activity_logs for key actions like role changes, listing approvals, and application decisions. [Mandatory]

Admin: View basic dashboard numbers such as active jobs and applications per week. [Stretch]




2. Database ERD (Third Normal Form):
Note on Week 1 prototype alignment: The initial Week 1 migrations used placement_jobs and applications.user_id. In the full 3NF schema below, placement_jobs maps to opportunities and applicants reference candidate_profiles via candidate_id.
erDiagram
    users ||--o| candidate_profiles : has
    users ||--o{ companies : owns
    users ||--o{ application_status_histories : changes
    users ||--o{ notifications : receives
    users ||--o{ activity_logs : performs

    companies ||--o{ opportunities : publishes

    candidate_profiles ||--o{ candidate_skill : lists
    skills ||--o{ candidate_skill : tagged_in

    opportunities ||--o{ opportunity_skill : requires
    skills ||--o{ opportunity_skill : required_by

    opportunities ||--o{ applications : receives
    candidate_profiles ||--o{ applications : submits

    applications ||--o{ application_status_histories : tracks



Core Table Specifications
users: PK id. Unique email. Columns: name, email, password, role (candidate, employer, admin), status (active, suspended), timestamps.

candidate_profiles: PK id. FK user_id to users.id (cascade on delete), unique. Columns: headline, bio, location, experience_level, availability, resume_url, timestamps.

companies: PK id. FK owner_id to users.id (restrict on delete). Unique slug. Columns: name, slug, industry, location, website, verification_status, timestamps.

opportunities: PK id. FK company_id to companies.id (cascade on delete), FK posted_by to users.id (restrict on delete). Unique slug. Columns: title, description, location, job_type, salary_min, salary_max, status (draft, published, closed), application_deadline, published_at, timestamps.

skills: PK id. Unique slug and name. Columns: name, slug, category, timestamps.

opportunity_skill: Composite PK (opportunity_id, skill_id). FKs to opportunities.id and skills.id (both cascade on delete). Column: is_required (boolean).

candidate_skill: Composite PK (candidate_id, skill_id). FKs to candidate_profiles.id and skills.id (both cascade on delete). Columns: proficiency (beginner, intermediate, advanced), years_exp.

applications: PK id. FK opportunity_id to opportunities.id (cascade on delete), FK candidate_id to candidate_profiles.id (cascade on delete). Composite unique constraint on (opportunity_id, candidate_id). Columns: status, resume_url, cover_note, applied_at, timestamps.

application_status_histories: PK id. FK application_id to applications.id (cascade on delete), FK changed_by to users.id (restrict on delete). Columns: from_status (nullable for first submission), to_status, changed_by, note (nullable), created_at. No updated_at column because rows are immutable.

notifications: PK id (UUID). FK user_id to users.id (cascade on delete). Columns: type, data (JSON), read_at, created_at.

activity_logs: PK id. FK actor_id to users.id (set null on delete). Columns: action, subject_type, subject_id, metadata (JSON), ip_address, created_at.


Duplicate-Apply Guard and Immutability
To prevent race conditions when a candidate double-clicks apply, the applications table uses a database-level composite unique constraint on (opportunity_id, candidate_id). In Laravel, the service catches unique constraint errors (SQLSTATE 23000 or 23505) and returns HTTP 409 Conflict for API requests or a clear validation error for Inertia requests.

Every status update runs inside a single DB::transaction() that updates applications.status and appends a new row to application_status_histories with from_status, to_status, changed_by, note, and created_at. Updates and deletes on application_status_histories are blocked at the Policy level.

Indexing Strategy
Opportunity filtering:

opportunities(status, published_at) for default published job feeds.

opportunities(status, job_type, location, application_deadline) for combined filter queries.

opportunities(company_id, status) for the employer dashboard.

opportunity_skill(skill_id, opportunity_id) for fast lookup by skill tag.

Candidate search:

candidate_profiles(location, availability, experience_level) for structured candidate filtering.

candidate_skill(skill_id, proficiency, candidate_id) for finding candidates by required skill.

Applications and audit queries:

applications(opportunity_id, status, created_at) for the employer applicant pipeline.

applications(candidate_id, created_at) for the candidate applications list.

application_status_histories(application_id, created_at) for status timeline ordering.

notifications(user_id, read_at, created_at) for unread badges and feeds.

activity_logs(subject_type, subject_id, created_at) for admin audit filtering.



3. System Architecture Overview:
Inertia Web Route Flow
Browser (Vue 3) -> routes/web.php (session auth and role middleware) -> FormRequest validation -> Laravel Policy authorization -> Service class (business logic and DB::transaction) -> Eloquent models -> Queued Jobs (notifications, emails, activity logging) -> Inertia::render -> Vue 3 page component.

Versioned REST API Flow (/api/v1)
API client -> routes/api.php (Sanctum token auth and rate limiting) -> FormRequest validation -> Laravel Policy authorization -> Service class -> Eloquent models -> JSON API Resource with standard status codes (200, 201, 403, 404, 409, 422).

Layer Responsibilities
Controllers stay thin and only coordinate validation, authorization, service calls, and responses.

Laravel Policies act as the single place for RBAC and ownership checks.

Service classes (such as ApplicationService and OpportunityService) hold shared business logic so web and API routes behave identically.

Queued Jobs handle slower background work such as sending status change notifications and writing activity logs.



RBAC Permission Matrix:
Manage own profile and skills: Candidate (Allow), Employer (Allow), Admin (Allow)

Create or edit company profile: Candidate (Deny), Employer (Own only), Admin (Allow)

Create, edit, or close opportunities: Candidate (Deny), Employer (Own company only), Admin (Allow)

Browse published opportunities: Candidate (Allow), Employer (Allow), Admin (Allow)

Submit job application: Candidate (Allow), Employer (Deny), Admin (Deny)

View applications: Candidate (Own only), Employer (Own company listings), Admin (Allow)

Change application status: Candidate (Deny), Employer (Own company listings), Admin (Allow)

View application_status_histories: Candidate (Own applications), Employer (Own company listings), Admin (Allow)

Manage skills taxonomy: Candidate (Deny), Employer (Deny), Admin (Allow)

Verify companies or moderate listings: Candidate (Deny), Employer (Deny), Admin (Allow)

View activity_logs and manage users: Candidate (Deny), Employer (Deny), Admin (Allow)



4. 6-Week Technical Implementation Plan
Weekly Milestones
Week 1: Local setup, Git branching (main and develop), PR template, initial prototype migrations, and this Technical Design Document in docs/ARCHITECTURE.md.

Week 2: Full 3NF migrations, composite indexes, unique constraints, Eloquent relationships, factories, and idempotent seeders.

Week 3: Auth and RBAC middleware and Policies, service layer classes, and Inertia Vue 3 dashboards for Candidate and Employer.

Week 4: Opportunity and skill search/filtering, application submission with duplicate guard, immutable status history UI, and queued notifications.

Week 5: Versioned REST API (/api/v1) with Sanctum, Admin moderation panel, activity_logs viewer, and automated feature/unit tests.

Week 6: Performance check (eager loading to avoid N+1 queries and index verification), security review, MySQL 8 compatibility check, documentation cleanup, and final demo.

Key Risks and Mitigations
Duplicate application race conditions: Handled by the database unique key on (opportunity_id, candidate_id) plus clean 409 Conflict responses.

SQLite vs. MySQL differences: Local dev uses SQLite while production targets MySQL 8, so migrations avoid engine-specific raw SQL and are tested with migrate:fresh --seed.

N+1 query slowdowns: Use eager loading with() on opportunity lists, skill tags, and application timelines.

Scope creep: Finish all Mandatory stories before starting Stretch items like messaging or advanced analytics.

Synthetic Dataset Plan (Idempotent Seeders)
Users: 1 Admin, 10 Employers, 50 Candidates using fake names and emails only.

Companies and Opportunities: 10 companies and 40 opportunities across draft, published, and closed statuses.

Skills: 25 normalized skills across Backend, Frontend, DevOps, Data, and Design, with 3 to 6 attached per candidate and opportunity.

Applications and Histories: 120 unique (opportunity_id, candidate_id) applications, each with 2 to 4 sequential rows in application_status_histories.