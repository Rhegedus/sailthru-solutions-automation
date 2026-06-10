# Solutions Engineering Toolkit

An enterprise-grade orchestration, ingestion, testing, and support toolkit designed for Solutions Engineers. This toolkit consolidates legacy automation scripts into a clean, modular, and highly secure framework leveraging the Sailthru and Zendesk APIs.

---

## Directory Architecture

The repository is structured into distinct, modular functional layers:

```
├── Core/
│   └── require.php                 # Centralized environment parser & operational router
├── Ingestion-Engines/
│   ├── CSV-to-API.php              # High-volume streaming CSV user update engine
│   └── Spider_from_file.php        # Content ingestion and URL spidering engine
├── Messaging-Orchestration/
│   ├── Send.php                    # Transactional dispatch testing and load testing utility
│   ├── Check_if_user_exists.php    # CSV-driven user existence and audit tool
│   ├── Copy_Template.php           # Cross-account template cloning utility
│   ├── List_Report.php             # Client mailing lists reporting and audit utility
│   └── zendesk/                    # Sanitized Zendesk support auditing tools
│       ├── require.php             # Zendesk API router & curl wrapper
│       ├── GetArticle.php          # Retrieve Zendesk help article metadata
│       ├── GetOrg.php              # Fetch organization information
│       ├── GetTicket.php           # Retrieve and format support ticket details
│       ├── GetUser.php             # Search user information by ID
│       ├── GetUsers.php            # List Zendesk agents and admins
│       ├── Recent.php              # List recent support tickets
│       └── User_Article_Counts.php # Audit help article counts written by agents
├── Client-Workflows/
│   └── wowcher/
│       ├── manual_campaign.php     # Specialized staggered campaign blast scheduler
│       └── location.txt            # Staging location reference config
└── SDK-Integrations/
    ├── PHP/                        # Native PHP client SDK wrapper submodule
    └── Ruby/                       # Native Ruby client SDK wrapper submodule
```

---

## Core Architecture

### The Centralized Router (`Core/require.php`)
The toolkit operates under a **Zero-Leak Security Boundary**. No passwords, developer profile credentials, or API keys are hardcoded in any script files. 

Instead, the operational router `Core/require.php` parses and routes all API client initialization dynamically. When scripts request a client for a specific developer profile using the `userkey($name)` or `account($name)` functions, the router resolves credentials via environment variables using a tiered priority loader:
1. **Profile-Specific Suffix Sourcing:** Checks for environment variables specific to the username (e.g., `SAILTHRU_API_KEY_ROBERT` and `SAILTHRU_API_SECRET_ROBERT`).
2. **Universal Sourcing Fallback:** Falls back to the default `SAILTHRU_API_KEY` and `SAILTHRU_API_SECRET` standard keys.
3. **Graceful Fail-Safe Exit:** If no matching keys are found, it terminates execution with a detailed instructional output.

It also loads the core PHP client classes from `SDK-Integrations/PHP/` relatively, providing standalone portability, and exposes utility helpers like base64-to-hex ID converters (`send_to_object`/`object_to_send`) and export job loaders (`auto_download`).

---

## Local Configuration

To run the toolkit scripts locally, configure the required system environment variables. You can save the following template to a file (e.g., `setup_env.sh`) and execute it in your shell:

```bash
#!/usr/bin/env bash

# ==============================================================================
# Solutions Engineering Toolkit - Local Configuration Template
# ==============================================================================

# 1. Global Sailthru Credentials
export SAILTHRU_API_KEY="your-global-api-key"
export SAILTHRU_API_SECRET="your-global-api-secret"

# 2. Profile-Specific Credentials (e.g., for profile "robert" or "test_1")
export SAILTHRU_API_KEY_ROBERT="robert-specific-api-key"
export SAILTHRU_API_SECRET_ROBERT="robert-specific-api-secret"

export SAILTHRU_API_KEY_TEST_1="test1-specific-api-key"
export SAILTHRU_API_SECRET_TEST_1="test1-specific-api-secret"

# 3. Cross-Account Copying Credentials
export SAILTHRU_FROM_API_KEY="source-account-api-key"
export SAILTHRU_FROM_API_SECRET="source-account-api-secret"
export SAILTHRU_TO_API_KEY="destination-account-api-key"
export SAILTHRU_TO_API_SECRET="destination-account-api-secret"

# 4. Zendesk Integration Credentials
export ZENDESK_API_KEY="your-zendesk-token"
export ZENDESK_USER="your-email@example.com"
export ZENDESK_URL="https://your-subdomain.zendesk.com/api/v2"

echo "Solutions Engineering Toolkit Environment variables successfully loaded!"
```

To apply the variables, run:
```bash
source setup_env.sh
```

---

## Utility Breakdown

### 1. Ingestion Engines
*   **`CSV-to-API.php`**: Processes high-volume CSV files containing user details, uploading fields to user profiles and optional mailing lists.
    ```bash
    php Ingestion-Engines/CSV-to-API.php --user robert --file input.csv --list "Weekly Newsletter"
    ```
*   **`Spider_from_file.php`**: Takes a plain-text file of URLs, cleans the query strings, and triggers Sailthru's Content Crawler to spider/update the articles on the platform. Includes a `--test` dry-run mode.
    ```bash
    php Ingestion-Engines/Spider_from_file.php --user robert --file urls.txt --spider 1
    ```

### 2. Messaging Orchestration
*   **`Send.php`**: A command-line client to send or schedule transactional emails using saved templates. Features built-in parameters for load testing (`--n <count>`) and scheduling offsets.
    ```bash
    php Messaging-Orchestration/Send.php --user robert --email user@example.com --template "Welcome Email" --n 5
    ```
*   **`Check_if_user_exists.php`**: Takes a list of user emails in a CSV and returns an audit spreadsheet indicating user existence and any API error logs.
    ```bash
    php Messaging-Orchestration/Check_if_user_exists.php --user robert --read users.csv --write audit_results.csv
    ```
*   **`Copy_Template.php`**: Clones email templates from a source account to a destination account.
    ```bash
    php Messaging-Orchestration/Copy_Template.php --file templates_to_copy.csv
    ```
*   **`List_Report.php`**: Iterates through a CSV of client configurations (comprising Name, CID, Keys) and outputs a detailed list audit report (names, IDs, subscriber counts, last-sent times) for each client.
    ```bash
    php Messaging-Orchestration/List_Report.php --file cids.csv
    ```

### 3. Specialized Customer Workflows
*   **Wowcher Campaign Schedulers (`Client-Workflows/wowcher/`)**: Schedules daily geographical newsletters. Features automated staggered delivery offsets (adding 2 minutes every 5 campaigns) to manage campaign volume.
    ```bash
    php Client-Workflows/wowcher/manual_campaign.php
    ```

### 4. Zendesk Support Auditing
*   Contains action scripts that query Zendesk ticket, article, and user databases to generate audit summaries.
    ```bash
    php Messaging-Orchestration/zendesk/GetTicket.php --ticket 847291
    ```

---

## SDK Integrations

The toolkit bundles native client wrapper libraries for standard language integration:
*   **`SDK-Integrations/PHP/`**: Fully configured composer-friendly PHP client wrapper.
*   **`SDK-Integrations/Ruby/`**: Native Ruby client wrapper, packagable as a gem using the Rakefile.
