# Feature Toggles - Architecture Diagram

## System Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                    Hefmart Flag Module                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │              Admin Interface                             │   │
│  │  (/admin/hefmart_flag/toggles)                           │   │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐   │   │
│  │  │ List View    │  │ Create Form  │  │ Edit Form    │   │   │
│  │  │ - All toggles│  │ - Add new    │  │ - Update     │   │   │
│  │  │ - Quick state│  │ - Validation │  │ - Lock key   │   │   │
│  │  └──────────────┘  └──────────────┘  └──────────────┘   │   │
│  └──────────────────────────────────────────────────────────┘   │
│                          │                                       │
│                          ▼                                       │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │         Controller Layer                                 │   │
│  │  (HefmartFlagController)                                │   │
│  │  - featureToggles() - Display list & operations        │   │
│  │  - toggleFeatureState() - Toggle state via POST        │   │
│  │  - Updated index() - Main dashboard                    │   │
│  └──────────────────────────────────────────────────────────┘   │
│                          │                                       │
│                          ▼                                       │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │         Form Layer                                       │   │
│  │  ┌─────────────────┐  ┌──────────────────────────────┐  │   │
│  │  │ FeatureToggle   │  │ FeatureToggleDeleteForm      │  │   │
│  │  │ Form            │  │ - Confirmation              │  │   │
│  │  │ - toggle_key    │  │ - Safe deletion             │  │   │
│  │  │ - title         │  └──────────────────────────────┘  │   │
│  │  │ - description   │                                     │   │
│  │  │ - state         │                                     │   │
│  │  └─────────────────┘                                     │   │
│  └──────────────────────────────────────────────────────────┘   │
│                          │                                       │
│                          ▼                                       │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │         Service Layer                                    │   │
│  │  (FeatureToggleService)                                │   │
│  │                                                          │   │
│  │  CRUD:                  State Mgmt:       Queries:      │   │
│  │  - createToggle()       - enable()        - getToggle() │   │
│  │  - getToggle()          - disable()       - getAll...() │   │
│  │  - updateToggle()       - toggleState()   - getBy...()  │   │
│  │  - deleteToggle()       - isEnabled()                   │   │
│  │                                                          │   │
│  └──────────────────────────────────────────────────────────┘   │
│                          │                                       │
│                          ▼                                       │
│  ┌──────────────────────────────────────────────────────────┐   │
│  │         Database Layer                                   │   │
│  │  (hefmart_feature_toggles table)                        │   │
│  │                                                          │   │
│  │  Columns:                                               │   │
│  │  - id (PRIMARY KEY)                                     │   │
│  │  - toggle_key (UNIQUE) - Machine name                 │   │
│  │  - title - Display name                                │   │
│  │  - description - Documentation                         │   │
│  │  - state (0/1) - Off/On                               │   │
│  │  - created - Timestamp                                 │   │
│  │  - updated - Timestamp                                 │   │
│  │                                                          │   │
│  └──────────────────────────────────────────────────────────┘   │
│                                                                   │
└─────────────────────────────────────────────────────────────────┘

                    ┌─────────────────────────┐
                    │   Drush Commands        │
                    │ (CLI Interface)         │
                    │                         │
                    │ - toggle-list           │
                    │ - toggle-create         │
                    │ - toggle-state          │
                    │ - toggle-enable         │
                    │ - toggle-disable        │
                    │ - toggle-delete         │
                    └─────────────────────────┘
                            │
                            ▼
                    (Uses Service Layer)

┌─────────────────────────────────────────────────────────────────┐
│              Custom Module Usage                                │
│  (In your theme/module code)                                   │
│                                                                  │
│  $service = \Drupal::service('hefmart_flag.feature_...');      │
│  if ($service->isEnabled('toggle_key')) {                      │
│    // Feature-specific code                                    │
│  }                                                              │
└─────────────────────────────────────────────────────────────────┘
```

## Data Flow

### Create New Toggle
```
Admin Form → Controller → Service → Database
   ↓           ↓         ↓         ↓
 UI Input    Validation  CRUD    Save
              & Routing  Logic   Record
```

### Check if Enabled in Code
```
Custom Code → Service Layer → Database Query → Return Boolean
    ↓             ↓               ↓              ↓
Get Service   getToggleByKey   SQL SELECT   TRUE/FALSE
             or isEnabled()
```

### Admin Quick Toggle
```
UI Button → Ajax/POST → Controller → Service → Database Update
   ↓          ↓            ↓          ↓           ↓
Toggle    Send ID    toggleState() Flip(0/1)   Update State
 Button            Handler       Logic         & Timestamp
```

## File Organization

```
hefmart_flag/
│
├── Documentation/
│   ├── FEATURE_TOGGLES.md          ← Full implementation guide
│   ├── QUICK_REFERENCE.md          ← API quick reference
│   ├── USAGE_EXAMPLES.md           ← Real-world examples
│   ├── IMPLEMENTATION_CHECKLIST.md ← Deployment guide
│   └── IMPLEMENTATION_SUMMARY.md   ← Overview
│
├── Core Files/
│   ├── hefmart_flag.info.yml       ← Module info
│   ├── hefmart_flag.install        ← Database schema (UPDATED)
│   ├── hefmart_flag.services.yml   ← Service registration (UPDATED)
│   ├── hefmart_flag.routing.yml    ← Routes (UPDATED)
│   └── hefmart_flag.module         ← Module hooks
│
└── src/
    │
    ├── Service/
    │   ├── ParagraphVersionService.php  (existing)
    │   └── FeatureToggleService.php     (NEW)
    │       ├── createToggle()
    │       ├── getToggle() / getToggleByKey()
    │       ├── updateToggle()
    │       ├── deleteToggle()
    │       ├── enable() / disable() / toggleState()
    │       ├── isEnabled()
    │       └── getAllToggles()
    │
    ├── Controller/
    │   └── HefmartFlagController.php    (UPDATED)
    │       ├── index()
    │       ├── featureToggles()         (NEW)
    │       └── toggleFeatureState()     (NEW)
    │
    ├── Form/
    │   ├── ParagraphVersionForm.php     (existing)
    │   ├── FeatureToggleForm.php        (NEW)
    │   │   ├── buildForm()
    │   │   └── submitForm()
    │   └── FeatureToggleDeleteForm.php  (NEW)
    │       ├── getQuestion()
    │       └── submitForm()
    │
    └── Commands/
        └── HefmartFlagCommands.php      (UPDATED)
            ├── listFeatureToggles()       (NEW)
            ├── createFeatureToggle()      (NEW)
            ├── toggleFeatureState()       (NEW)
            ├── enableFeatureToggle()      (NEW)
            ├── disableFeatureToggle()     (NEW)
            └── deleteFeatureToggle()      (NEW)
```

## Dependency Injection

```
Services (hefmart_flag.services.yml):
│
├── hefmart_flag.feature_toggle_service
│   └── Depends on: Database Connection
│
└── hefmart_flag.commands
    └── Depends on:
        ├── hefmart_flag.paragraph_version_service
        └── hefmart_flag.feature_toggle_service
```

## Request/Response Flow (Create Toggle)

```
User fills form        Admin Form           Form validation       Service processes       Database updated
on UI page             submitted            & CSRF check          data & rules            & Success message
   ↓                      ↓                      ↓                     ↓                       ↓
/admin/hefmart/    → Controller → FeatureToggleForm → FeatureToggleService → SQL INSERT → Messenger
toggles/create         creates                submits              createToggle()          addMessage()
                       form        (success/error)                  returns ID              Redirect
```

## State Management

```
Database Value (state)     Controller Check    Code Usage
     ↓                          ↓                   ↓
     0 (OFF)        →  isEnabled() = FALSE  →  Don't show feature
                       ↑
     1 (ON)         →  isEnabled() = TRUE   →  Show feature
```

---

This architecture ensures:
- ✅ Clean separation of concerns
- ✅ Service-oriented design
- ✅ Reusable components
- ✅ Testable code
- ✅ Easy maintenance
- ✅ Scalable implementation

