# 🚀 How to Use FixMyCode

Welcome to **FixMyCode**, your autonomous WordPress runtime healing infrastructure. This plugin intercepts unexpected PHP code crashes, translates complex stack traces into plain English, and generates a one-click atomic patch to fix your site instantly.

Follow these simple steps to set up the plugin and generate your free Gemini AI API Key.

---

## 🔑 Step 1: Generate Your Gemini API Key

Because Google AI Studio updated its security infrastructure (as of mid-2026), standard API keys might require binding to bypass network routing restrictions. Follow these exact steps:

1. Open your browser and go to the **[Google Cloud Console Credentials Page](https://console.cloud.google.com/apis/credentials)**.
2. Sign in with your standard Google/Gmail account.
3. In the project selection dropdown menu (top left), select the project tied to your AI development environment (usually starting with `gen-lang-client-...`).
4. Click the **`+ Create Credentials`** button at the top of the dashboard.
5. Select **`API key`** from the dropdown options.
6. **Critical Step:** In the side drawer configuration panel that appears:
   * Look for the checkbox option: **"Authenticate API calls through a service account"**.
   * **Check this box** and select the default service account listed in the dropdown menu.
   * Leave application restrictions set to **None**.
7. Click the blue **`Create`** button.
8. Copy your new API key string (it will start with an `AQ.` or `AIzaSy` layout prefix).

---

## 🛠️ Step 2: Configure the Plugin

1. Log into your local WordPress Admin Dashboard (`/wp-admin`).
2. Look at your left-hand sidebar menu—you will see the **FixMyCode** tab located perfectly right above the *Appearance* section.
3. Click on **FixMyCode**.
4. In the **Gemini AI API Configuration** card at the top, paste your copied key into the password field.
5. Click **Save API Configuration Key**.

---

## 🧪 Step 3: See It In Action (Run a Crash Test)

1. Open a separate browser tab and navigate to your test script to trigger an intentional runtime crash line:
   `http://localhost/wp-website5/wordpress/test-crash.php`
2. Head right back to your **FixMyCode Ledger** dashboard and hit refresh.
3. You will see a new **PENDING** row displaying the error data intercepted by the runtime hook.
4. Click **Analyze Patch**. 

The engine will load a side-by-side diagnostic:
* 🧠 **AI Root-Cause Diagnostic Analysis:** A plain-English breakdown of why the crash happened.
* ❌ **Vulnerable Code:** The exact line causing the server failure.
* ✅ **Remediation Patch:** The safe code replacement generated autonomously by Gemini.

---

## ⚡ Step 4: Deploying & Managing Patches

* **Atomic Deployment:** Click the green **`Deploy Atomic One-Click Patch`** button. The plugin will instantly alter your target test file on the server, swap out the broken line, and resolve the error. If you refresh `test-crash.php`, the error will be gone!
* **Discretionary Housekeeping:** Want to clean up your workspace? Click the red-bordered **`Clear`** button on any row at any time to permanently remove that log from your dashboard and database ledger, completely at your own discretion.