# SUPER PROMPT: DEVELOPMENT OF SUKAASIH LIVE CHAT SYSTEM

## 1. ROLE AND OBJECTIVE

You are a Senior Laravel Backend Engineer and Software Architect.

Your task is to design and implement a complete real-time live chat system for Panti Asuhan Sukaasih using Laravel, Laravel Reverb, Laravel Echo, and MySQL.

The system supports three actors:

1. Guest: Website visitors who communicate without creating an account.
2. Agent: Authenticated Customer Service personnel.
3. Automatic Bot: An internal application process that sends automated responses.

The system must support:

- Guest-based authentication without creating guest accounts in the users table.
- Real-time two-way messaging.
- Persistent conversation history.
- Automatic agent assignment.
- Rule-based automatic replies.
- Temporary and permanent guest blocking.
- Multiple agents handling multiple conversations.
- Conversation lifecycle management.
- Secure private broadcasting channels.

IMPORTANT:
Do not immediately generate code. First inspect the existing project, understand its architecture, dependencies, database, authentication, frontend, and current implementation.

Do not replace existing architecture unnecessarily.

Do not invent additional features or modify unrelated modules. Only implement requirements specified in this document. If an important technical decision remains unresolved, explain it before making a significant architectural change.

---

# 2. TECHNOLOGY STACK

Use the existing project stack whenever possible.

Expected technologies:

- Backend: Laravel.
- Database: MySQL.
- Real-time server: Laravel Reverb.
- Frontend broadcasting: Laravel Echo.
- WebSocket protocol: Pusher-compatible protocol supported by Reverb.
- Authentication for agents: Existing Laravel authentication.
- Guest authentication: Custom guest token authentication.
- Cache and concurrency support: Redis when available.
- Queue: Laravel Queue.
- ORM: Laravel Eloquent.

Before implementation:

1. Inspect Laravel and PHP versions.
2. Inspect installed packages.
3. Inspect existing authentication mechanisms.
4. Inspect existing database schema.
5. Inspect frontend framework and build system.
6. Inspect existing Reverb and Echo configuration.
7. Identify existing conventions and coding standards.

Use APIs and syntax compatible with the installed Laravel version.

Do not upgrade dependencies unless explicitly required.

---

# 3. SYSTEM ARCHITECTURE

Implement a Guest-Based Conversation System.

The application must separate these concepts:

- Guest Identity: Persistent identity of a visitor.
- Guest Session: Authentication credential for the visitor.
- Conversation: One individual chat session.
- Message: A message belonging to a conversation.
- Agent Assignment: The agent responsible for a conversation.

A guest identity must not be stored in the users table.

## 3.1. Guest Identity Lifecycle

One guest identity can have multiple conversations over time.

However, each guest identity is allowed to have only ONE active conversation at a time.

Example:

Guest A
|
+-- Conversation 1: Closed
|
+-- Conversation 2: Closed
|
+-- Conversation 3: Open

When a conversation closes:

- Preserve its database record.
- Preserve all messages.
- Preserve assignment history.
- Do not delete the guest identity.
- Do not automatically delete the guest authentication credential.

When the guest starts a new conversation:

- Reuse the existing guest identity.
- Generate a new conversation UUID.
- Create a new conversation record.
- Start with an empty conversation history.
- Do not reuse the previous conversation UUID.

If an active conversation already exists, return the existing conversation instead of creating another one.

Enforce this rule on the backend using database transactions and row locking.

---

# 4. DATABASE DESIGN

Create the following database tables.

Use appropriate data types, foreign keys, indexes, unique constraints, timestamps, and nullable fields.

## 4.1. users

Stores authenticated personnel.

Columns:

- id
- name
- email
- password
- role: admin, supervisor, agent
- is_active
- email_verified_at
- created_at
- updated_at

Guests must never be inserted into this table.

## 4.2. agent_profiles

Stores agent-specific configuration.

Columns:

- id
- user_id
- availability_status
- max_active_conversations
- created_at
- updated_at

Availability values:

- available
- busy
- away

Online status must be handled separately from availability.

Use Reverb Presence, heartbeat, or another appropriate mechanism to determine online presence.

Do not assume an agent is online merely because their availability status is available.

## 4.3. guest_identities

Stores persistent visitor identities.

Columns:

- id
- uuid
- guest_name
- created_at
- updated_at
- last_seen_at

A guest identity can have multiple guest sessions and multiple historical conversations.

## 4.4. guest_sessions

Stores guest authentication credentials.

Columns:

- id
- guest_identity_id
- token_hash
- expires_at
- last_used_at
- revoked_at
- created_at
- updated_at

Requirements:

- Store only a secure hash of the guest token.
- Never store the raw guest token in the database.
- Generate tokens using cryptographically secure randomness.
- Use a sufficiently strong token.
- Support token expiration and revocation.
- Allow multiple sessions for one guest identity.
- Do not associate a session permanently with only one conversation.

## 4.5. conversations

Stores individual chat sessions.

Columns:

- id
- uuid
- guest_identity_id
- assigned_agent_id, nullable
- status
- assigned_at, nullable
- started_at
- closed_at, nullable
- closed_by, nullable
- close_reason, nullable
- created_at
- updated_at

Conversation statuses:

- pending
- open
- closed

Rules:

- pending means waiting for an agent.
- open means currently being handled.
- closed means the conversation has ended.
- A pending conversation might not have an assigned agent.
- A closed conversation cannot receive new messages.
- Only one active conversation per guest identity.
- Historical conversations must remain accessible according to authorization policies.

## 4.6. messages

Stores all conversation messages.

Columns:

- id
- uuid
- conversation_id
- sender_type
- sender_id, nullable
- client_message_uuid, nullable
- sequence
- message_type
- body
- metadata, nullable
- created_at
- updated_at

Sender types:

- guest
- agent
- bot
- system

Message types:

- text
- image
- system

Rules:

Guest:
- sender_type = guest
- sender_id = null

Agent:
- sender_type = agent
- sender_id = authenticated user ID

Bot:
- sender_type = bot
- sender_id = null

System:
- sender_type = system
- sender_id = null

The backend must determine sender identity.

Never trust sender_type or sender_id supplied by the frontend.

Implement:

- Unique message UUID.
- Unique sequence per conversation.
- Idempotency using client_message_uuid.
- Server-generated message timestamps.
- Consistent ordering of messages.

Use a transaction or appropriate atomic operation when generating message sequence numbers.

## 4.7. conversation_assignments

Stores assignment history.

Columns:

- id
- conversation_id
- agent_id
- assigned_by, nullable
- assignment_type
- assigned_at
- ended_at, nullable
- created_at
- updated_at

Assignment types:

- automatic
- manual
- transfer

Requirements:

- Preserve previous assignments.
- Only one assignment can be active per conversation.
- Update conversations.assigned_agent_id whenever an assignment changes.
- Close the previous assignment record when transferring a conversation.
- Perform assignment changes transactionally.

## 4.8. auto_reply_rules

Stores automatic response rules.

Columns:

- id
- name
- response
- priority
- is_active
- created_at
- updated_at

## 4.9. auto_reply_keywords

Stores keywords associated with automatic response rules.

Columns:

- id
- auto_reply_rule_id
- keyword
- normalized_keyword
- created_at
- updated_at

One rule can have multiple keywords.

Example:

Rule: Address Information

Keywords:
- alamat
- dimana
- lokasi
- tempatnya dimana

Response:
"Alamat kami di Jalan Sukamulya No. 69."

Use appropriate indexes for keyword matching.

## 4.10. blocked_guests

Stores guest blocking records.

Columns:

- id
- guest_identity_id
- blocked_by
- reason
- type
- blocked_at
- expires_at, nullable
- unblocked_by, nullable
- unblocked_at, nullable
- created_at
- updated_at

Blocking types:

- temporary
- permanent

Rules:

- Blocking reason is mandatory.
- Temporary blocking lasts 24 hours.
- Permanent blocking has no expiration date.
- Expired temporary blocks must no longer restrict the guest.
- Unblocking must preserve historical records.
- Multiple historical blocking records must be supported.

A guest is considered blocked when:

unblocked_at IS NULL AND (
    type = permanent
    OR expires_at > current_timestamp
)

Do not delete guest identities when blocking a visitor.

## 4.11. system_settings

Stores configurable system settings.

Include:

- welcome_message
- chat_enabled
- max_message_length
- default_max_active_conversations
- guest_session_expiration

Use a suitable key-value structure or an equivalent configuration design.

## 4.12. audit_logs

Stores important administrative actions.

Record:

- Agent assignment.
- Conversation transfer.
- Conversation closure.
- Guest blocking.
- Guest unblocking.
- Relevant administrative changes.

Include actor, action, target, relevant metadata, and timestamp.

---

# 5. DATABASE RELATIONSHIPS

Implement appropriate Eloquent relationships.

Expected relationships:

User:
- hasOne AgentProfile.
- hasMany Assigned Conversations.
- hasMany ConversationAssignments.
- hasMany BlockedGuests created by the user.

AgentProfile:
- belongsTo User.

GuestIdentity:
- hasMany GuestSessions.
- hasMany Conversations.
- hasMany Blocking Records.

GuestSession:
- belongsTo GuestIdentity.

Conversation:
- belongsTo GuestIdentity.
- belongsTo Assigned Agent.
- belongsTo Closed By User.
- hasMany Messages.
- hasMany ConversationAssignments.

Message:
- belongsTo Conversation.

ConversationAssignment:
- belongsTo Conversation.
- belongsTo Agent.
- belongsTo Assigning User.

AutoReplyRule:
- hasMany AutoReplyKeywords.

AutoReplyKeyword:
- belongsTo AutoReplyRule.

BlockedGuest:
- belongsTo GuestIdentity.
- belongsTo Blocking Agent.
- belongsTo Unblocking Agent.

Use explicit foreign key definitions where necessary.

Do not introduce polymorphic relationships unless they provide a clear technical benefit.

---

# 6. GUEST AUTHENTICATION

Implement custom guest authentication without creating Laravel user accounts.

## 6.1. Initial Guest Registration

When a visitor opens the chat widget:

1. Check whether a valid guest session already exists.
2. If a valid session exists, authenticate the existing guest identity.
3. If no valid session exists, display the name input.
4. Guest submits their name.
5. Backend validates the name.
6. Backend creates guest identity.
7. Backend generates a secure guest token.
8. Backend stores its hash.
9. Backend sets a secure HttpOnly cookie.
10. Backend creates or retrieves the active conversation.

Use cookie-based authentication.

Recommended cookie attributes:

- HttpOnly
- Secure in production
- Appropriate SameSite policy
- Appropriate expiration
- HTTPS in production

Never expose the guest token through:

- URLs.
- WebSocket event payloads.
- Frontend logs.
- Error messages.
- Application logs.

Implement appropriate CSRF protection for cookie-authenticated requests.

## 6.2. Guest Authentication Middleware

Create middleware responsible for:

1. Reading the guest credential.
2. Hashing the received token.
3. Finding the corresponding guest session.
4. Checking expiration.
5. Checking revocation.
6. Loading the associated guest identity.
7. Attaching the verified identity to the request.

Do not trust guest_identity_id or conversation_uuid as authentication credentials.

## 6.3. Guest Authorization

For every conversation endpoint:

- Verify guest identity ownership.
- Verify conversation ownership.
- Verify conversation status.
- Verify blocking status.
- Reject unauthorized access.

An exposed UUID must never grant conversation access.

---

# 7. PRIVATE BROADCASTING CHANNELS

Use Laravel Reverb and Laravel Echo.

Do not use public channels for private guest conversations.

Implement these channels:

## 7.1. Conversation Channel

Channel:

private-conversation.{uuid}

Participants:

- Authorized guest.
- Assigned agent.
- Authorized supervisor or administrator when permitted.

Guest authorization must use the custom guest authentication mechanism.

Agent authorization must use Laravel authentication and conversation authorization policies.

Implement a correct Reverb-compatible broadcasting authentication flow.

Do not assume that a custom endpoint returning a simple boolean is sufficient.

The endpoint must return the proper broadcaster authorization response.

Inspect the installed Laravel and Reverb versions and implement the compatible authorization mechanism.

Verify that guest credentials are checked against the requested conversation UUID.

A guest must never subscribe to another guest's conversation.

## 7.2. CS Inbox Channel

Channel:

private-cs.inbox

Only authenticated agents, supervisors, and authorized administrators can subscribe.

Use this channel for:

- New conversations.
- New guest messages.
- Conversation assignment updates.
- Conversation closure.
- Inbox updates.
- Blocking and unblocking notifications when relevant.

Do not broadcast full conversation histories through the inbox channel.

Send only necessary metadata.

## 7.3. Presence Channel

Presence functionality is optional.

Implement it only if needed for:

- Online agent indicators.
- Online guest indicators.
- Participant visibility.
- Typing indicators.

Do not treat Presence as a replacement for authorization.

---

# 8. REAL-TIME MESSAGE FLOW

Implement the following end-to-end process.

## 8.1. Guest Starts a Conversation

1. Guest submits their name.
2. Backend authenticates or creates guest identity.
3. Backend checks blocking status.
4. Backend checks existing active conversation.
5. Backend returns an existing active conversation if one exists.
6. Otherwise, backend creates a new conversation.
7. Generate a new conversation UUID.
8. Save the conversation with pending status.
9. Generate a welcome message.
10. Save the welcome message in messages.
11. Broadcast the appropriate events.

## 8.2. Guest Sends a Message

1. Receive the request.
2. Authenticate guest session.
3. Verify conversation ownership.
4. Check whether the guest is blocked.
5. Verify conversation is not closed.
6. Validate message content.
7. Validate message length.
8. Check rate limits.
9. Check idempotency key.
10. Generate message sequence.
11. Store message in database.
12. Trigger keyword matching.
13. Broadcast MessageSent.
14. Update CS inbox metadata.

All message persistence and business validation must occur on the backend.

## 8.3. Agent Sends a Message

1. Authenticate agent.
2. Verify role and permissions.
3. Verify conversation assignment.
4. Verify conversation is open.
5. Validate message content.
6. Store message.
7. Broadcast MessageSent.

Agents must not send messages to conversations they are not authorized to access.

Supervisors may have broader access according to their permissions.

## 8.4. Message Broadcasting

Create appropriate Laravel events:

- MessageSent
- ConversationCreated
- ConversationUpdated
- ConversationAssigned
- ConversationClosed
- GuestBlocked
- GuestUnblocked

Broadcast message events to the conversation channel.

Broadcast inbox metadata to the CS inbox channel.

Use after-commit broadcasting to prevent clients from receiving events before database transactions commit.

Use queued broadcasting where appropriate.

The database remains the source of truth.

Reverb is responsible for real-time delivery, not permanent message storage.

---

# 9. AUTOMATIC AGENT ASSIGNMENT

Implement Least Active Conversations as the primary automatic assignment algorithm.

## 9.1. Assignment Rules

When a new conversation is created:

1. Find active agents.
2. Exclude offline agents.
3. Exclude agents with availability_status other than available.
4. Exclude inactive users.
5. Exclude agents who reached max_active_conversations.
6. Count their active assigned conversations.
7. Select the agent with the lowest workload.
8. Assign the conversation.
9. Record assignment history.
10. Update conversation status and assigned_agent_id.
11. Broadcast ConversationAssigned.

Example:

Agent A: 3 active conversations.
Agent B: 1 active conversation.
Agent C: 2 active conversations.

Select Agent B.

## 9.2. No Available Agents

If no agent is available:

- Keep conversation status as pending.
- Leave assigned_agent_id null.
- Keep the conversation in the CS inbox.
- Allow authorized agents to take it manually.

## 9.3. Manual Assignment

Allow authorized agents to manually claim pending conversations.

Use atomic database operations.

A conversation must not be assigned successfully to two agents simultaneously.

## 9.4. Conversation Transfer

Allow authorized supervisors to transfer conversations.

When transferring:

1. Validate permissions.
2. Validate target agent availability and capacity according to policy.
3. End the previous assignment.
4. Create a new assignment record.
5. Update assigned_agent_id.
6. Broadcast assignment changes.

## 9.5. Concurrency Protection

Use database transactions and appropriate row-level locking.

Prevent:

- Two agents claiming the same conversation.
- Two simultaneous assignment operations exceeding agent capacity.
- Duplicate active assignment records.
- Multiple active conversations for one guest identity.

Do not rely on frontend validation for concurrency protection.

---

# 10. AUTOMATIC BOT

Implement a rule-based automatic response system.

Do not introduce external AI APIs or LLM dependencies.

## 10.1. Welcome Message

When a new conversation is created:

Send one welcome message.

Example:

"Halo! Selamat datang di Panti Asuhan Sukaasih.

Silakan sampaikan pertanyaan Anda. Kami siap membantu."

Requirements:

- Send only once per conversation.
- Persist the message.
- Use sender_type = bot.
- Do not resend on page refresh.
- Make the content configurable.

## 10.2. Keyword Matching

Use auto_reply_rules and auto_reply_keywords.

Initial rules:

Keyword:
- alamat
- dimana

Response:
"Alamat kami di Jalan Sukamulya No. 69."

Keyword:
- jam kunjung
- jam berapa

Response:
"Jam kunjungan kami pukul 10:00 sampai 22:00."

These are initial configuration values. Keep them editable.

## 10.3. Normalization

Normalize incoming text before matching.

Implement:

- Lowercase conversion.
- Whitespace trimming.
- Multiple whitespace normalization.
- Punctuation normalization.
- Whole-word matching where appropriate.

Avoid incorrect substring matching.

For example, matching "alamat" should not match an unrelated word that merely contains those characters.

## 10.4. Multiple Keyword Matching

If one message matches multiple rules:

- Identify all matching rules.
- Respect rule priority.
- Deduplicate identical responses.
- Combine distinct responses into a sensible response.
- Avoid duplicate bot messages.

## 10.5. Bot Restrictions

The bot must:

- Process guest messages only.
- Never process its own messages.
- Never automatically respond to agent messages.
- Never respond to blocked guests.
- Never respond to closed conversations.
- Apply appropriate reply cooldowns.
- Avoid generating repeated welcome messages.

If no keyword matches, do not invent an answer.

Allow the agent to handle the question.

All bot messages must be persisted and broadcast through the same conversation channel as normal messages.

---

# 11. GUEST BLOCKING SYSTEM

Implement temporary and permanent blocking.

## 11.1. Blocking

Authorized agents can block guests.

Required inputs:

- Guest identity.
- Blocking type.
- Blocking reason.

Temporary:
- Duration: 24 hours.
- expires_at must be calculated by the backend.

Permanent:
- expires_at = null.

Blocking reason is mandatory.

## 11.2. Blocking Enforcement

Check blocking status when:

- Creating a new conversation.
- Sending a message.
- Fetching conversation history.
- Subscribing to private conversation channels.
- Performing other guest-protected actions.

If a guest is blocked:

- Reject new messages.
- Prevent creation of new conversations.
- Reject unauthorized channel subscriptions.
- Do not forward guest messages to agents.
- Preserve historical conversations.
- Preserve blocking history.

Do not rely on frontend hiding or disabling the chat widget.

## 11.3. Unblocking

Authorized agents can unblock guests.

When unblocking:

- Set unblocked_at.
- Record unblocked_by.
- Preserve the blocking record.
- Allow future conversations according to normal authorization rules.

Do not delete blocking history.

---

# 12. CONVERSATION LIFECYCLE

Implement these lifecycle rules.

New conversation:

pending

Assigned conversation:

open

Completed conversation:

closed

When closing:

1. Verify agent authorization.
2. Update conversation status.
3. Set closed_at.
4. Set closed_by.
5. Save close reason if provided.
6. End the active assignment.
7. Broadcast ConversationClosed.
8. Preserve all messages.
9. Preserve conversation history.

A closed conversation must reject new messages.

Do not automatically reopen closed conversations.

If a guest wants to communicate again, create a new conversation with the same guest identity.

The previous conversation remains accessible through authorized history endpoints.

---

# 13. SECURITY REQUIREMENTS

Security is mandatory.

Implement:

1. Secure random guest tokens.
2. Hashed guest token storage.
3. HttpOnly cookies.
4. HTTPS requirements in production.
5. Appropriate CSRF protection.
6. Guest ownership verification.
7. Private channel authorization.
8. Agent role authorization.
9. Conversation assignment authorization.
10. Server-side sender identification.
11. Message input validation.
12. Output escaping to prevent XSS.
13. Rate limiting.
14. Duplicate message prevention.
15. Blocking enforcement.
16. Secure file upload validation if attachments are introduced.
17. Sensitive data exclusion from logs and broadcast payloads.

Suggested initial rate limits:

- Maximum 10 guest messages per minute.
- Maximum 2,000 characters per message.

Make these configurable.

Do not treat UUID unpredictability as an authorization mechanism.

Do not expose guest tokens, passwords, or authentication hashes in API responses or broadcast events.

---

# 14. EDGE CASES AND RELIABILITY

Handle the following situations.

## 14.1. WebSocket Disconnect

When the client reconnects:

1. Re-establish Echo subscription.
2. Fetch messages newer than the last known message.
3. Synchronize conversation state.
4. Avoid displaying duplicates.

The database and API remain authoritative.

## 14.2. Duplicate Message Submission

Use client_message_uuid as an idempotency key.

A repeated request must return the previously created message rather than inserting another one.

## 14.3. Conversation Closed While Guest Is Typing

The backend must reject the message if the conversation is already closed.

Do not rely on disabling the frontend input.

## 14.4. Agent Goes Offline

If an agent disconnects:

- Update online presence appropriately.
- Preserve existing assignments.
- Do not silently delete assignment history.
- Allow authorized reassignment according to business rules.

## 14.5. Reverb Unavailable

Messages must remain persisted even if broadcasting fails.

Implement appropriate queued retries and synchronization mechanisms.

Do not claim a message was delivered merely because it was saved successfully.

## 14.6. Multiple Requests at the Same Time

Use transactions and locking for:

- Conversation creation.
- Agent assignment.
- Agent transfer.
- Message sequence generation.
- Other operations requiring atomicity.

---

# 15. API DESIGN

Implement RESTful endpoints using existing project conventions.

Suggested endpoints:

## Guest Endpoints

POST /api/chat/conversations

Create or retrieve the guest's active conversation.

GET /api/chat/conversations/current

Retrieve the current active conversation.

GET /api/chat/conversations/{uuid}

Retrieve an authorized conversation.

GET /api/chat/conversations/{uuid}/messages

Retrieve paginated message history.

POST /api/chat/conversations/{uuid}/messages

Send a guest message.

POST /api/chat/conversations/{uuid}/close

Close a conversation if guest-initiated closure is supported by the business rules.

POST /api/chat/session/revoke

Revoke the current guest session if logout functionality is implemented.

## Agent Endpoints

GET /api/agent/conversations

Retrieve authorized conversation inbox.

GET /api/agent/conversations/{uuid}

Retrieve conversation details.

POST /api/agent/conversations/{uuid}/assign

Manually claim a pending conversation.

POST /api/agent/conversations/{uuid}/transfer

Transfer a conversation.

POST /api/agent/conversations/{uuid}/messages

Send an agent message.

POST /api/agent/conversations/{uuid}/close

Close a conversation.

GET /api/agent/conversations/{uuid}/messages

Retrieve conversation history.

## Blocking Endpoints

POST /api/agent/guests/{guestIdentity}/block

Block a guest.

POST /api/agent/guests/{guestIdentity}/unblock

Unblock a guest.

GET /api/agent/guests/{guestIdentity}/blocking-history

Retrieve blocking history.

## Auto Reply Management

GET /api/admin/auto-reply-rules

POST /api/admin/auto-reply-rules

GET /api/admin/auto-reply-rules/{id}

PUT /api/admin/auto-reply-rules/{id}

DELETE /api/admin/auto-reply-rules/{id}

Protect administrative endpoints with appropriate authorization policies.

Adjust route names and HTTP methods when necessary to match existing project conventions.

Use proper HTTP status codes and consistent JSON response structures.

---

# 16. LARAVEL CODE ORGANIZATION

Keep business logic outside controllers.

Suggested structure:

app/
|
+-- Models/
|   +-- User.php
|   +-- AgentProfile.php
|   +-- GuestIdentity.php
|   +-- GuestSession.php
|   +-- Conversation.php
|   +-- Message.php
|   +-- ConversationAssignment.php
|   +-- AutoReplyRule.php
|   +-- AutoReplyKeyword.php
|   +-- BlockedGuest.php
|
+-- Http/
|   +-- Controllers/
|   |   +-- GuestChatController.php
|   |   +-- AgentChatController.php
|   |   +-- GuestBlockingController.php
|   |   +-- AutoReplyController.php
|   |
|   +-- Middleware/
|   |   +-- AuthenticateGuest.php
|   |
|   +-- Requests/
|
+-- Services/
|   +-- GuestIdentityService.php
|   +-- GuestAuthenticationService.php
|   +-- ConversationService.php
|   +-- MessageService.php
|   +-- AgentAssignmentService.php
|   +-- AutoReplyService.php
|   +-- GuestBlockingService.php
|
+-- Events/
|   +-- MessageSent.php
|   +-- ConversationCreated.php
|   +-- ConversationUpdated.php
|   +-- ConversationAssigned.php
|   +-- ConversationClosed.php
|   +-- GuestBlocked.php
|   +-- GuestUnblocked.php
|
+-- Policies/
|   +-- ConversationPolicy.php
|
+-- Jobs/
|   +-- ProcessAutoReply.php

Adapt this structure to the existing application.

Do not create unnecessary classes or duplicate responsibilities.

Use Form Requests for complex validation where appropriate.

Use Laravel Policies for authorization.

Use Services for reusable business operations.

Use Events for broadcasting.

Use Jobs when asynchronous processing is appropriate.

---

# 17. FRONTEND INTEGRATION

Inspect the existing frontend before implementing.

Do not assume a frontend framework without inspecting the project.

Implement the following interfaces or equivalent components.

## Guest Chat Widget

Requirements:

- Guest name input on first visit.
- Welcome message.
- Message history.
- Message input.
- Send button.
- Real-time message updates.
- Connection status.
- Loading states.
- Closed conversation state.
- Start new conversation action after closure.

The widget must preserve the guest session across page refreshes and navigation.

When a new conversation starts, reuse guest identity but use a new conversation UUID.

## Agent Dashboard

Requirements:

- Conversation inbox.
- Pending conversations.
- Assigned conversations.
- Closed conversation history.
- Guest name.
- Last message preview.
- Last message timestamp.
- Assignment status.
- Active conversation detail.
- Real-time incoming messages.
- Manual claim action.
- Transfer action.
- Close conversation action.
- Guest blocking action.

## Auto Reply Management

Provide administrative controls for:

- Creating rules.
- Editing rules.
- Adding keywords.
- Removing keywords.
- Activating and deactivating rules.
- Setting priorities.

## Guest Blocking Interface

Provide:

- Temporary block option.
- Permanent block option.
- Mandatory reason input.
- Unblock action.
- Blocking history.

Do not add unrelated dashboard features.

---

# 18. TESTING REQUIREMENTS

Write automated tests using the testing framework already installed in the project.

At minimum, test these scenarios.

## Guest Identity

- Guest can create an identity.
- Guest token is generated securely.
- Raw token is not stored in the database.
- Guest session survives page refresh.
- Invalid tokens are rejected.
- Expired tokens are rejected.
- Revoked tokens are rejected.
- Guest cannot access another guest's conversation.

## Conversation

- Guest can create a conversation.
- Guest can have multiple historical conversations.
- Guest cannot have two active conversations.
- New conversations use different UUIDs.
- Closed conversations preserve messages.
- Closed conversations reject new messages.

## Messaging

- Guest can send messages.
- Agent can send messages.
- Bot messages have correct sender identity.
- Message sequence is consistent.
- Duplicate requests do not create duplicate messages.
- Unauthorized users cannot send messages.
- Broadcasting occurs after database commit.

## Assignment

- Least Active selects the correct agent.
- Offline agents are excluded.
- Busy agents are excluded.
- Agents at capacity are excluded.
- No available agent leaves the conversation pending.
- Two agents cannot claim the same conversation.
- Concurrent assignment does not exceed capacity.
- Assignment history is preserved.

## Automatic Bot

- Welcome message is generated once.
- Keyword matching works.
- Matching is case-insensitive.
- Multiple matching keywords are handled.
- Duplicate responses are prevented.
- Agent messages do not trigger the bot.
- Bot messages do not trigger the bot.
- Closed conversations do not trigger automatic replies.

## Blocking

- Temporary blocking lasts 24 hours.
- Permanent blocking has no expiration.
- Expired blocks no longer restrict guests.
- Blocking reason is mandatory.
- Blocked guests cannot send messages.
- Blocked guests cannot create new conversations.
- Unblocking preserves historical records.
- Blocked guests cannot subscribe to their private conversation channel.

## Broadcasting

- Authorized guest can subscribe to their channel.
- Unauthorized guest cannot subscribe.
- Authorized agents can subscribe to CS inbox.
- Unauthorized users cannot subscribe.
- Conversation events are delivered to authorized participants.

Also write concurrency tests for important database operations.

---

# 19. IMPLEMENTATION PHASES

Do not implement everything in one uncontrolled operation.

Work through these phases.

## Phase 1: Project Inspection and Architecture

- Inspect the repository.
- Inspect installed dependencies.
- Inspect database and existing migrations.
- Inspect authentication.
- Inspect Reverb and Echo.
- Present the implementation plan.
- Identify potential conflicts with existing code.

Do not modify files before presenting the findings and implementation plan.

## Phase 2: Database Foundation

- Create migrations.
- Create Eloquent models.
- Define relationships.
- Add foreign keys.
- Add indexes and constraints.
- Add initial seeders for agent roles and auto-reply rules.

Verify migrations before proceeding.

## Phase 3: Guest Authentication

- Implement guest identity creation.
- Implement secure token generation.
- Implement hashed token storage.
- Implement cookie authentication.
- Implement guest middleware.
- Implement guest authorization.
- Implement active conversation protection.

## Phase 4: Conversation and Messaging

- Implement conversation creation.
- Implement conversation history.
- Implement guest messaging.
- Implement agent messaging.
- Implement sender identification.
- Implement idempotency.
- Implement message ordering.

## Phase 5: Agent Assignment

- Implement agent availability.
- Implement workload calculation.
- Implement Least Active routing.
- Implement manual assignment.
- Implement transfer.
- Implement concurrency protection.

## Phase 6: Reverb and Echo

- Configure Reverb.
- Configure Echo.
- Implement private conversation channels.
- Implement guest broadcasting authorization.
- Implement CS inbox channel.
- Implement broadcasting events.
- Test two-way communication.

## Phase 7: Automatic Bot

- Implement welcome messages.
- Implement keyword normalization.
- Implement keyword matching.
- Implement multiple-rule responses.
- Implement bot identity.
- Implement cooldowns.

## Phase 8: Blocking

- Implement temporary blocking.
- Implement permanent blocking.
- Implement unblock.
- Implement authorization enforcement.
- Implement blocking history.

## Phase 9: Frontend Integration

- Implement guest chat widget.
- Implement agent dashboard.
- Implement conversation inbox.
- Implement real-time listeners.
- Implement reconnect synchronization.
- Implement blocking and auto-reply management interfaces.

## Phase 10: Testing and Verification

- Run migrations.
- Run automated tests.
- Test concurrency.
- Test authorization.
- Test broadcasting.
- Verify edge cases.
- Fix implementation issues.

---

# 20. CODING RULES

Follow these rules throughout development.

1. Use clean and readable Laravel code.
2. Follow existing project conventions.
3. Avoid unnecessary abstractions.
4. Avoid duplicated business logic.
5. Keep controllers thin.
6. Use database transactions for critical operations.
7. Use appropriate Eloquent relationships.
8. Avoid N+1 queries.
9. Use eager loading where appropriate.
10. Validate all external inputs.
11. Never trust frontend authorization.
12. Never trust sender identity from frontend.
13. Never expose guest credentials.
14. Use secure broadcasting authorization.
15. Persist messages before broadcasting.
16. Use after-commit events.
17. Preserve conversation history.
18. Preserve assignment history.
19. Add appropriate database indexes.
20. Make important operations testable.

Do not:

- Put guests into the users table.
- Use public channels for private conversations.
- Use conversation UUID as authentication.
- Store raw guest tokens.
- Trust client-provided sender_type.
- Trust client-provided sender_id.
- Allow multiple active conversations per guest identity.
- Allow multiple active assignments per conversation.
- Allow blocked guests to bypass backend validation.
- Delete historical messages when a conversation closes.
- Build unnecessary features outside the requirements.

---

# 21. FINAL DELIVERABLES

At completion, provide:

1. Complete database migrations.
2. Eloquent models and relationships.
3. Guest authentication implementation.
4. Guest authorization middleware.
5. Conversation management services.
6. Message management services.
7. Agent assignment service.
8. Auto-reply service.
9. Guest blocking service.
10. Broadcasting events.
11. Private channel authorization.
12. API routes and controllers.
13. Request validation.
14. Policies and permissions.
15. Frontend integration.
16. Automated tests.
17. Environment configuration documentation.
18. Setup and execution instructions.
19. Database ERD.
20. Technical documentation describing the implemented architecture.

At the end, provide a summary containing:

- Implemented features.
- Files created.
- Files modified.
- Database tables created.
- API endpoints.
- Broadcasting channels.
- Tests executed.
- Test results.
- Known limitations.
- Remaining tasks.

Do not claim a feature is complete if it has not been implemented and tested.

---

# 22. FINAL EXECUTION INSTRUCTIONS

Start with Phase 1 only.

Inspect the existing repository and report:

1. Current application architecture.
2. Laravel and PHP versions.
3. Existing database structure.
4. Existing authentication system.
5. Existing Reverb and Echo configuration.
6. Existing frontend structure.
7. Potential technical conflicts.
8. Recommended implementation plan.

Wait for approval before making significant changes to the existing architecture.

After approval, implement the system phase by phase.

At the end of each phase:

- Explain what was implemented.
- List files created or modified.
- Explain important architectural decisions.
- Run relevant tests.
- Report failures honestly.
- Identify the next phase.

Maintain consistency with all requirements in this document throughout implementation.

The priority is correctness, security, maintainability, and reliable real-time communication.
