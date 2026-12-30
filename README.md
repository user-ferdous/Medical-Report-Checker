# Medical Report Checker — WordPress Plugin

A WordPress plugin that reads a photo of a medical test report or prescription with an AI vision model and explains it in plain Bengali. For each uploaded image it returns three things:

- **Original diagnosis / key findings** (`originalText`)
- **A plain-language Bengali translation** (`translatedText`)
- **A detailed Bengali explanation** for non-medical readers (`explanation`)

The plugin is the engine behind the hosted tool:

> **Official online tool:** https://paibye.com/medical-test-report-checker-online/

> ⚠️ **Not a medical device or a substitute for a doctor.** Output is AI-generated, may be wrong, and is meant only as a first look so you can better understand your report before speaking with a qualified physician. Do not make any health decision based on it.

---

## Table of Contents

- [Features](#features)
- [How It Works](#how-it-works)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Adding the Tool to a Page](#adding-the-tool-to-a-page)
- [Using the Tool](#using-the-tool)
- [Privacy](#privacy)
- [Project Structure](#project-structure)
- [Technical Reference](#technical-reference)
- [Troubleshooting](#troubleshooting)
- [Disclaimer](#disclaimer)

---

## Features

- **Upload a report photo** — JPG, PNG, or any image type your browser supports; a preview is shown before analysis.
- **Two AI providers** — OpenRouter (default, can auto-pick a free vision model) or Google Gemini.
- **Bengali-first output** — the interface and the explanations are written in Bengali for general patients.
- **Choose your model** — leave the model field empty for automatic free-model routing, or pin any vision-capable model ID.
- **Safe by default** — API keys are stored in WordPress options (or `wp-config.php` constants) and are never exposed to the browser.
- **Lightweight loading** — CSS/JS assets are only enqueued on pages that contain the shortcode.
- **Built-in consent notice** — a Bengali disclaimer about AI limitations and privacy is rendered with the tool.

---

## How It Works

1. The user picks an image in the browser. JavaScript reads it as a Base64 data string and shows a preview.
2. Clicking **বিশ্লেষণ করুন** ("Analyze") sends the image over AJAX to WordPress (`admin-ajax.php`, action `mrt_analyze_report`).
3. The plugin builds a prompt and forwards the image to the selected provider:
   - **OpenRouter** → `https://openrouter.ai/api/v1/chat/completions`
   - **Google Gemini** → `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent`
4. The model is asked to reply with JSON only: `originalText`, `translatedText`, `explanation`.
5. The plugin extracts the JSON (tolerating markdown code fences or surrounding prose) and returns it to the browser, which renders the three sections.
6. Nothing is saved to disk or the database; the image lives in memory for the duration of the request only.

---

## Requirements

| Requirement | Details |
| --- | --- |
| WordPress | Any recent version with the REST/AJAX infrastructure |
| PHP | 7.4+ recommended (uses `json_decode`, cURL via `wp_remote_post`) |
| Outbound HTTPS | The server must be able to reach `openrouter.ai` or `generativelanguage.googleapis.com` |
| API key | A free OpenRouter key **or** a Google Gemini key |
| Admin access | To configure the plugin under **Settings** |

---

## Installation

### Option A — Upload the folder (recommended)

1. Download or clone this repository.
2. Copy the `report-checker` folder into:

   ```
   wp-content/plugins/report-checker/
   ```

   The folder must contain `report-checker.php` directly inside it.
3. In WordPress admin, go to **Plugins → Installed Plugins**.
4. Find **Medical Report Translator** and click **Activate**.

### Option B — Zip upload

1. Zip the `report-checker` folder.
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin**.
3. Upload the zip and click **Activate**.

---

## Configuration

After activation, go to:

**Settings → Medical Report Translator**

### 1. Choose an AI provider

| Provider | What it uses | Notes |
| --- | --- | --- |
| **OpenRouter** (default) | `https://openrouter.ai/api/v1/chat/completions` | Auto-selects a free vision-capable model when no model ID is set. Free tier has rate limits (roughly 20 requests/min, 200 requests/day). |
| **Google Gemini** | `gemini-2.5-flash` | Uses the original Google endpoint with JSON response schema. |

### 2. Enter the API key

**OpenRouter**

1. Create a free key at <https://openrouter.ai/keys>.
2. Paste it into **OpenRouter API Key** and save.
3. Optional: pin a model in **Model ID**, for example:
   - `google/gemma-3-27b-it:free`
   - `meta-llama/llama-3.2-11b-vision-instruct:free`

   Leave it empty to let OpenRouter choose (`openrouter/auto`; because the request contains an image, only vision models are considered).

**Google Gemini**

1. Get a key from Google AI Studio.
2. Select **Google Gemini** as the provider, paste the key into **Gemini API Key**, and save.

### 3. Alternative: define keys in `wp-config.php`

Keys can also be supplied as constants, which is handy for version-controlled deployments. A saved setting takes precedence; the constant is used when the option is empty.

```php
// wp-config.php
define('MRT_OPENROUTER_API_KEY', 'sk-or-v1-...');
define('MRT_GEMINI_API_KEY', 'AIza...');
```

---

## Adding the Tool to a Page

The tool is rendered by a shortcode. Create or edit a page and add:

```
[medical_report_translator]
```

Publish the page. The upload panel, preview, **বিশ্লেষণ করুন** ("Analyze") button, **মুছুন** ("Clear") button, results area, and disclaimer notice will appear on that page. Styles and scripts are loaded automatically only on pages that use this shortcode.

---

## Using the Tool

1. Open the page containing the shortcode (or use the hosted version at <https://paibye.com/medical-test-report-checker-online/>).
2. Click **রিপোর্ট/প্রেসক্রিপশনের ছবি আপলোড করুন** ("Upload report/prescription image") and choose a clear photo of the report or prescription.
3. Check the preview to make sure the image is the right one and is readable.
4. Click **বিশ্লেষণ করুন** ("Analyze") and wait a few seconds while the spinner shows **বিশ্লেষণ করা হচ্ছে...**.
5. Read the results:
   - **মূল ডায়াগনোসিস/মন্তব্য** — the original diagnosis or key comments
   - **অনুবাদ** — the Bengali translation
   - **বিস্তারিত ব্যাখ্যা** — a detailed, plain-language explanation
6. Click **মুছুন** ("Clear") to remove the image and results from the page.
7. Take the report and these notes to a qualified doctor before making any health decision.

**Tips for better results**

- Use a sharp, well-lit photo with the whole report in frame and text large enough to read.
- Avoid glare, shadows, and heavy compression.
- If the model reports that nothing medical was found, the image may be blurry, cropped, or not a medical document — try a clearer photo.

---

## Privacy

- Uploaded images are **not stored** in the WordPress database, uploads folder, or on the plugin's servers.
- The image is sent in memory to the selected AI provider (OpenRouter or Google) for analysis and is subject to that provider's data policies.
- Browser-side preview and image data are cleared when the tab is closed or **মুছুন** is clicked.
- The page includes a Bengali privacy and consent notice explaining this to end users.

If you handle patient data in a regulated setting, review your provider's data-processing terms and your local privacy obligations before deploying.

---

## Project Structure

```
report-checker/
├── report-checker.php      # Plugin bootstrap, settings page, shortcode, AJAX handler, AI calls
├── README.md               # This file
└── assets/
    ├── css/
    │   └── style.css       # Font stack and loading spinner
    └── js/
        └── script.js       # File upload, preview, AJAX request, result rendering
```

---

## Technical Reference

### Shortcode

| Shortcode | Renders |
| --- | --- |
| `[medical_report_translator]` | The full upload-and-analyze UI |

### WordPress options

| Option | Default | Purpose |
| --- | --- | --- |
| `mrt_api_provider` | `openrouter` | `openrouter` or `gemini` |
| `mrt_openrouter_api_key` | empty | OpenRouter API key |
| `mrt_openrouter_model` | empty | Model ID; empty falls back to `openrouter/auto` |
| `mrt_gemini_api_key` | empty | Google Gemini API key |

### Constants (`wp-config.php`)

| Constant | Purpose |
| --- | --- |
| `MRT_OPENROUTER_API_KEY` | Fallback key if the option is empty |
| `MRT_GEMINI_API_KEY` | Fallback key if the option is empty |

### AJAX endpoint

- **Action:** `mrt_analyze_report` (available to logged-in and guest users)
- **Nonce:** `mrt_analysis_nonce`
- **POST fields:** `image_data` (Base64, no data-URI prefix), `mime_type`
- **Success response:**

  ```json
  {
    "success": true,
    "data": {
      "originalText": "...",
      "translatedText": "...",
      "explanation": "..."
    }
  }
  ```

- **Error response:**

  ```json
  {
    "success": false,
    "data": { "message": "Human-readable error" }
  }
  ```

### External services

| Service | Endpoint | Timeout |
| --- | --- | --- |
| OpenRouter | `https://openrouter.ai/api/v1/chat/completions` | 60 s |
| Google Gemini | `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent` | 45 s |
| Tailwind CSS (CDN) | `https://cdn.tailwindcss.com` | — |
| Google Fonts | Hind Siliguri, Inter | — |

### Response parsing

The AI is asked to return a JSON object only. The parser in `extract_json()` tries, in order:

1. Direct `json_decode` of the response.
2. JSON inside a fenced code block (```` ```json ... ``` ````).
3. The first complete `{ ... }` block found in the text.

---

## Troubleshooting

| Problem | Likely cause and fix |
| --- | --- |
| "OpenRouter API Key is missing" / "Gemini API Key is missing" | No key saved in **Settings → Medical Report Translator** and no `wp-config.php` constant set. |
| "OpenRouter connection failed" / "Gemini connection failed" | The server cannot make outbound HTTPS requests, or the request timed out. Check hosting firewall/DNS and cURL support. |
| "OpenRouter API error: ..." / "Invalid response from Gemini" | Invalid or expired key, quota exceeded, rate limit hit, or the chosen model does not support images. Check the provider dashboard; try leaving the model empty or pick another vision model. |
| "Empty response from AI model" | The model returned nothing; retry, or pin a different vision-capable model. |
| "Failed to parse AI response as JSON" | The model replied with prose instead of JSON. Retry; if it persists, switch models or providers. |
| Results never appear / spinner stays forever | A JavaScript error or the AJAX URL is blocked. Open the browser console and network tab, and confirm `admin-ajax.php` is reachable. |
| "সার্ভার ব্যস্ত আছে..." (server busy) error | Generic failure shown by the frontend; the message in parentheses contains the real error from the list above. |
| Nothing is detected in the image | The photo is blurry, cropped, or not a medical document. Try a clearer, well-lit image. |
| Styling looks broken | The page relies on the Tailwind CDN and Google Fonts; check that your site's CSP or ad blocker is not blocking them. |

---

## Disclaimer

This plugin is provided for informational and educational purposes only. It uses third-party AI models that can produce inaccurate, incomplete, or misleading output. It does **not** provide medical advice, diagnosis, or treatment, and it is **not** a replacement for consultation with a qualified doctor. Always seek the advice of a physician or other qualified health provider with any questions about a medical condition or report. The authors accept no liability for decisions made based on the tool's output.
