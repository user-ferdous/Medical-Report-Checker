<?php
/**
 * Plugin Name: Medical Report Translator
 * Description: AI-powered medical report analyzer and translator.
 * Version: 1.2.0
 * Author: Paibye
 */

if (!defined('ABSPATH')) {
    exit;
}

// Legacy constant support (Gemini key can still be set in wp-config.php)
if (!defined('MRT_GEMINI_API_KEY')) {
    define('MRT_GEMINI_API_KEY', '');
}
// OpenRouter key can also be set in wp-config.php
if (!defined('MRT_OPENROUTER_API_KEY')) {
    define('MRT_OPENROUTER_API_KEY', '');
}

class MedicalReportTranslator {

    public function __construct() {
        add_shortcode('medical_report_translator', array($this, 'render_shortcode'));
        add_action('wp_enqueue_scripts', array($this, 'maybe_enqueue_assets'));
        add_action('wp_ajax_mrt_analyze_report', array($this, 'handle_analysis_request'));
        add_action('wp_ajax_nopriv_mrt_analyze_report', array($this, 'handle_analysis_request'));
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    // -------------------------------------------------------------------------
    // Admin: Settings Page
    // -------------------------------------------------------------------------

    public function add_settings_page() {
        add_options_page(
            'Medical Report Translator Settings',
            'Medical Report Translator',
            'manage_options',
            'medical-report-translator',
            array($this, 'render_settings_page')
        );
    }

    public function register_settings() {
        register_setting('mrt_settings_group', 'mrt_api_provider',       'sanitize_text_field');
        register_setting('mrt_settings_group', 'mrt_gemini_api_key',     'sanitize_text_field');
        register_setting('mrt_settings_group', 'mrt_openrouter_api_key', 'sanitize_text_field');
        register_setting('mrt_settings_group', 'mrt_openrouter_model',   'sanitize_text_field');
    }

    public function render_settings_page() {
        $provider = get_option('mrt_api_provider', 'openrouter');
        ?>
        <div class="wrap">
            <h1>Medical Report Translator Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields('mrt_settings_group'); ?>
                <?php do_settings_sections('mrt_settings_group'); ?>
                <table class="form-table">

                    <!-- Provider Selection -->
                    <tr valign="top">
                        <th scope="row">AI Provider</th>
                        <td>
                            <select name="mrt_api_provider" id="mrt_api_provider" onchange="mrtToggleProviderFields()">
                                <option value="openrouter" <?php selected($provider, 'openrouter'); ?>>OpenRouter (Free auto-pick vision model)</option>
                                <option value="gemini"     <?php selected($provider, 'gemini'); ?>>Google Gemini</option>
                            </select>
                            <p class="description">
                                <strong>OpenRouter</strong> automatically picks a free, vision-capable model so you pay nothing.<br>
                                <strong>Gemini</strong> uses the original Google Gemini 2.5 Flash endpoint.
                            </p>
                        </td>
                    </tr>

                    <!-- OpenRouter Settings -->
                    <tbody id="mrt-openrouter-fields" style="<?php echo ($provider === 'gemini') ? 'display:none;' : ''; ?>">
                        <tr valign="top">
                            <th scope="row">OpenRouter API Key</th>
                            <td>
                                <input type="password"
                                       name="mrt_openrouter_api_key"
                                       value="<?php echo esc_attr(get_option('mrt_openrouter_api_key')); ?>"
                                       class="regular-text" />
                                <p class="description">
                                    Get a free key at <a href="https://openrouter.ai/keys" target="_blank">openrouter.ai/keys</a>.
                                    Free-tier models have rate limits (~20 req/min, 200 req/day).
                                </p>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row">Model ID <em>(optional)</em></th>
                            <td>
                                <input type="text"
                                       name="mrt_openrouter_model"
                                       value="<?php echo esc_attr(get_option('mrt_openrouter_model', '')); ?>"
                                       class="regular-text"
                                       placeholder="Leave empty for automatic free-model selection" />
                                <p class="description">
                                    Leave <strong>empty</strong> to let OpenRouter auto-select any available free vision model (<code>openrouter/auto</code>).<br>
                                    Or pin a specific model, e.g.&nbsp;<code>google/gemma-3-27b-it:free</code>,
                                    <code>meta-llama/llama-3.2-11b-vision-instruct:free</code>.
                                </p>
                            </td>
                        </tr>
                    </tbody>

                    <!-- Gemini Settings -->
                    <tbody id="mrt-gemini-fields" style="<?php echo ($provider === 'openrouter') ? 'display:none;' : ''; ?>">
                        <tr valign="top">
                            <th scope="row">Gemini API Key</th>
                            <td>
                                <input type="password"
                                       name="mrt_gemini_api_key"
                                       value="<?php echo esc_attr(get_option('mrt_gemini_api_key')); ?>"
                                       class="regular-text" />
                                <p class="description">Enter your Google Gemini API Key here.</p>
                            </td>
                        </tr>
                    </tbody>

                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <script>
        function mrtToggleProviderFields() {
            var provider = document.getElementById('mrt_api_provider').value;
            document.getElementById('mrt-openrouter-fields').style.display = (provider === 'openrouter') ? '' : 'none';
            document.getElementById('mrt-gemini-fields').style.display     = (provider === 'gemini')     ? '' : 'none';
        }
        </script>
        <?php
    }

    // -------------------------------------------------------------------------
    // Frontend
    // -------------------------------------------------------------------------

    public function maybe_enqueue_assets() {
        global $post;
        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'medical_report_translator')) {
            $this->enqueue_assets();
        }
    }

    public function enqueue_assets() {
        wp_enqueue_script('tailwindcss', 'https://cdn.tailwindcss.com', array(), null, false);
        wp_enqueue_style('mrt-google-fonts', 'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Inter:wght@400;500;700&display=swap', array(), null);
        wp_enqueue_style('mrt-style', plugin_dir_url(__FILE__) . 'assets/css/style.css', array(), '1.2.0');
        wp_enqueue_script('mrt-script', plugin_dir_url(__FILE__) . 'assets/js/script.js', array('jquery'), '1.2.0', true);
        wp_localize_script('mrt-script', 'mrt_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('mrt_analysis_nonce'),
        ));
    }

    public function render_shortcode() {
        ob_start();
        ?>
        <div id="medical-translator-root">
            <div class="container mx-auto p-4 flex flex-col min-h-screen">
                <header class="w-full max-w-5xl mx-auto text-center py-6">
                    <h1 class="text-4xl font-bold text-[#21a95a] mb-2">মেডিকেল ফাইল চেকার</h1>
                    <p class="text-gray-600 text-lg">আপনার মেডিকেল টেস্ট রিপোর্ট, প্রেসক্রিপশন সহজে বুঝুন অনলাইনে</p>
                </header>
                <main class="w-full max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 flex-grow">
                    <div class="md:col-span-1 bg-white p-6 rounded-xl shadow-md border border-gray-200">
                        <h2 class="text-xl font-semibold text-[#21a95a] mb-4 flex items-center">
                            <span class="mr-2 text-2xl">📤</span> ছবি ইনপুট
                        </h2>
                        <div class="mb-4">
                            <label for="file-upload" class="flex items-center justify-center px-4 py-8 border border-gray-300 rounded-lg cursor-pointer bg-gray-100 hover:bg-gray-200 transition-all duration-300 text-gray-700 font-semibold hover:scale-105 hover:ring-2 hover:ring-indigo-300 animate-pulse">
                                <span class="mr-2 text-xl">🖼️</span> রিপোর্ট/প্রেসক্রিপশনের ছবি আপলোড করুন
                            </label>
                            <input id="file-upload" type="file" accept="image/*" class="hidden">
                            <div id="image-preview-container" class="mt-4 text-center"></div>
                        </div>
                        <div class="mt-6 flex flex-col sm:flex-row gap-4">
                            <button id="translate-button" class="flex-1 px-6 py-3 rounded-lg text-white font-semibold transition-all duration-300 bg-[#21a95a] hover:bg-green-700 shadow-md">বিশ্লেষণ করুন</button>
                            <button id="clear-button" class="flex-1 px-6 py-3 rounded-lg border border-gray-300 text-gray-700 font-semibold bg-gray-100 hover:bg-gray-200 transition-all duration-300 shadow-md">মুছুন</button>
                        </div>
                    </div>
                    <div class="md:col-span-2 bg-white p-6 rounded-xl shadow-md border border-gray-200">
                        <h2 class="text-xl font-semibold text-[#21a95a] mb-4">আপনার ফাইলের বিস্তারিত</h2>
                        <div id="results-container">
                            <div class="bg-gray-50 p-6 rounded-lg text-center text-gray-500 border border-gray-200">
                                <p>আপনার মেডিকেল ফাইলের বিস্তারিত জানতে একটি ছবি আপলোড করুন।</p>
                            </div>
                        </div>
                        <div class="mt-8 p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-yellow-800 flex items-start shadow-sm">
                            <span class="flex-shrink-0 mr-3 text-2xl">⚠️</span>
                            <div>
                                <h3 class="font-semibold text-lg mb-1">ব্যবহার সম্পর্কিত শর্ত</h3>
                                <p class="text-sm">
                                    এই অ্যাপটি শুধুমাত্র রিপোর্ট সম্পর্কে প্রাথমিক ধারনা পাওয়ার জন্য। এটি AI এর মাধ্যমে কাজ করে তাই ভুল তথ্য দিতে পারে সুতরাং এটি কোনোভাবেই চিকিৎসকের পরামর্শ, রোগ শনাক্তকরণ বা চিকিৎসার বিকল্প নয়। আপনার স্বাস্থ্য নিয়ে কোনো সিদ্ধান্ত নেওয়ার আগে অবশ্যই একজন যোগ্য ডাক্তারকে দেখান।
                                    <br><br>
                                    <b>গোপনীয়তাঃ</b> আপনার প্রাইভেসির প্রতি আমরা শ্রদ্ধাশীল। এই অ্যাপে আপলোড করা কোন ছবিই আমরা সার্ভারে জমা রাখি না। আপনার ব্রাউজার ট্যাব বন্ধ হওয়ার সাথে সাথেই আপনার ডাটা স্বয়ংক্রিয় ভাবে মুছে যায়। (Processing happens securely in memory).
                                </p>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // -------------------------------------------------------------------------
    // AJAX handler — dispatches to OpenRouter or Gemini
    // -------------------------------------------------------------------------

    public function handle_analysis_request() {
        check_ajax_referer('mrt_analysis_nonce', 'nonce');

        if (empty($_POST['image_data'])) {
            wp_send_json_error(array('message' => 'No image data received.'));
        }
        if (empty($_POST['mime_type'])) {
            wp_send_json_error(array('message' => 'No mime type received.'));
        }

        $base64_image = sanitize_text_field($_POST['image_data']);
        $mime_type    = sanitize_text_field($_POST['mime_type']);
        $provider     = get_option('mrt_api_provider', 'openrouter');

        if ($provider === 'gemini') {
            $this->call_gemini($base64_image, $mime_type);
        } else {
            $this->call_openrouter($base64_image, $mime_type);
        }
    }

    // -------------------------------------------------------------------------
    // OpenRouter  (OpenAI-compatible, auto free-model selection)
    // -------------------------------------------------------------------------

    private function call_openrouter($base64_image, $mime_type) {

        // Resolve API key: DB option → wp-config constant
        $api_key = get_option('mrt_openrouter_api_key', '');
        if (empty($api_key) && defined('MRT_OPENROUTER_API_KEY') && MRT_OPENROUTER_API_KEY !== '') {
            $api_key = MRT_OPENROUTER_API_KEY;
        }
        if (empty($api_key)) {
            wp_send_json_error(array('message' => 'OpenRouter API Key is missing. Please configure it in Settings > Medical Report Translator.'));
        }

        // Model: use saved value or fall back to openrouter/auto.
        // openrouter/auto automatically routes to any available model;
        // because the request includes an image, OpenRouter will only
        // consider vision-capable models.
        $model = trim((string) get_option('mrt_openrouter_model', ''));
        if (empty($model)) {
            $model = 'openrouter/auto';
        }

        $prompt_text = 'তুমি একজন মেডিকেল অফিসার হিসাবে এই মেডিকেল রিপোর্ট ছবির মধ্যে থেকে চূড়ান্ত ডায়াগনোসিস বা গুরুত্বপূর্ণ মন্তব্য বের করো।
যদি মেডিকেল সম্পর্কিত কিছু না পাও, "originalText" হিসেবে "ডায়াগনোসিস রিপোর্ট সম্পর্কিত কিছু পাওয়া যায়নি।" লিখো। অনুবাদ ও ব্যাখ্যা খালি রাখো।
যদি মেডিকেল সম্পর্কিত কিছু পাও, তাহলে:
- মূল টেক্সটটি "originalText"
- এর সম্পূর্ণ এবং সহজবোধ্য বাংলা অনুবাদ "translatedText"
- এবং এর বিস্তারিত বাংলা ব্যাখ্যা "explanation" — এই তিনটি ফিল্ডে JSON আকারে দাও।
নিশ্চিত করো যে translatedText এবং explanation সম্পূর্ণরূপে বাংলায় লেখা হয়েছে।
এটি মেডিকেল লাইনে একদম অনভিজ্ঞ, সাধারন রোগি যাতে পড়ে ভালভাবে বুঝতে পারে সেভাবে ব্যাখ্যা করো। ৩০০ শব্দের মধ্যে।
IMPORTANT: Reply ONLY with a valid JSON object in this exact format — no markdown, no extra text:
{"originalText":"...","translatedText":"...","explanation":"..."}';

        // Build data URI so the image is embedded inline (OpenRouter standard)
        $data_uri = 'data:' . $mime_type . ';base64,' . $base64_image;

        $payload = array(
            'model'    => $model,
            'messages' => array(
                array(
                    'role'    => 'user',
                    'content' => array(
                        // Text first — improves parsing reliability per OpenRouter docs
                        array(
                            'type' => 'text',
                            'text' => $prompt_text,
                        ),
                        array(
                            'type'      => 'image_url',
                            'image_url' => array(
                                'url' => $data_uri,
                            ),
                        ),
                    ),
                ),
            ),
            // Request JSON output — honoured by most modern models
            'response_format' => array('type' => 'json_object'),
        );

        $response = wp_remote_post('https://openrouter.ai/api/v1/chat/completions', array(
            'body'    => json_encode($payload),
            'headers' => array(
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
                // Recommended OpenRouter headers for better routing analytics
                'HTTP-Referer'  => get_site_url(),
                'X-Title'       => get_bloginfo('name'),
            ),
            'timeout' => 60,
        ));

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => 'OpenRouter connection failed: ' . $response->get_error_message()));
        }

        $http_code = wp_remote_retrieve_response_code($response);
        $body      = wp_remote_retrieve_body($response);
        $data      = json_decode($body, true);

        if ($http_code !== 200) {
            $err_msg = isset($data['error']['message']) ? $data['error']['message'] : "HTTP {$http_code}";
            wp_send_json_error(array('message' => 'OpenRouter API error: ' . $err_msg, 'debug' => $data));
        }

        $content = isset($data['choices'][0]['message']['content'])
            ? trim($data['choices'][0]['message']['content'])
            : '';

        if (empty($content)) {
            wp_send_json_error(array('message' => 'Empty response from AI model.', 'debug' => $data));
        }

        $parsed = $this->extract_json($content);

        if ($parsed && isset($parsed['originalText'])) {
            wp_send_json_success($parsed);
        } else {
            wp_send_json_error(array('message' => 'Failed to parse AI response as JSON.', 'raw' => $content));
        }
    }

    // -------------------------------------------------------------------------
    // Google Gemini (original endpoint — kept for backwards compatibility)
    // -------------------------------------------------------------------------

    private function call_gemini($base64_image, $mime_type) {

        $api_key = get_option('mrt_gemini_api_key', '');
        if (empty($api_key) && defined('MRT_GEMINI_API_KEY') && MRT_GEMINI_API_KEY !== '') {
            $api_key = MRT_GEMINI_API_KEY;
        }
        if (empty($api_key)) {
            wp_send_json_error(array('message' => 'Gemini API Key is missing. Please configure it in Settings > Medical Report Translator.'));
        }

        $api_url      = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$api_key}";
        $prompt_text  = 'তুমি একজন মেডিকেল অফিসার হিসাবে এই মেডিকেল রিপোর্ট ছবির মধ্যে থেকে চূড়ান্ত ডায়াগনোসিস বা গুরুত্বপূর্ণ মন্তব্য বের করো।
        যদি মেডিকেল সম্পর্কিত কিছু না পাও, "originalText" হিসেবে "ডায়াগনোসিস রিপোর্ট সম্পর্কিত কিছু পাওয়া যায়নি।" লিখো। অনুবাদ ও ব্যাখ্যা খালি রাখো। এটি খুবই গুরুত্বপূর্ণ।
        যদি মেডিকেল সম্পর্কিত কিছু পাও, তাহলে:
        - মূল টেক্সটটি "originalText"
        - এর সম্পূর্ণ এবং সহজবোধ্য বাংলা অনুবাদ "translatedText"
        - এবং এর বিস্তারিত বাংলা ব্যাখ্যা "explanation" - এই তিনটি ফিল্ডে JSON আকারে দাও। নিশ্চিত করো যে translatedText এবং explanation সম্পূর্ণরূপে বাংলায় লেখা হয়েছে।
        - এটি মেডিকেল লাইনে একদম অনভিজ্ঞ, সাধারন রোগি যাতে পড়ে ভালভাবে বুঝতে পারে সেভাবে ব্যাখ্যা করো। ৩০০ শব্দের মধ্যে। সুদর ভাবে স্পেসিং অর ফরম্যাট করে।';

        $payload = array(
            'contents' => array(
                array(
                    'role'  => 'user',
                    'parts' => array(
                        array('text' => $prompt_text),
                        array(
                            'inlineData' => array(
                                'mimeType' => $mime_type,
                                'data'     => $base64_image,
                            ),
                        ),
                    ),
                ),
            ),
            'generationConfig' => array(
                'responseMimeType' => 'application/json',
                'responseSchema'   => array(
                    'type'             => 'OBJECT',
                    'properties'       => array(
                        'originalText'   => array('type' => 'STRING'),
                        'translatedText' => array('type' => 'STRING'),
                        'explanation'    => array('type' => 'STRING'),
                    ),
                    'propertyOrdering' => array('originalText', 'translatedText', 'explanation'),
                ),
            ),
        );

        $response = wp_remote_post($api_url, array(
            'body'    => json_encode($payload),
            'headers' => array('Content-Type' => 'application/json'),
            'timeout' => 45,
        ));

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => 'Gemini connection failed: ' . $response->get_error_message()));
        }

        $body    = wp_remote_retrieve_body($response);
        $data    = json_decode($body, true);
        $content = isset($data['candidates'][0]['content']['parts'][0]['text'])
            ? trim($data['candidates'][0]['content']['parts'][0]['text'])
            : '';

        if (!empty($content)) {
            $parsed = $this->extract_json($content);
            if ($parsed) {
                wp_send_json_success($parsed);
            } else {
                wp_send_json_error(array('message' => 'Failed to parse Gemini response.', 'raw' => $content));
            }
        } else {
            wp_send_json_error(array('message' => 'Invalid response from Gemini.', 'debug' => $data));
        }
    }

    // -------------------------------------------------------------------------
    // Helper: robustly extract a JSON object from model output.
    // Handles: plain JSON, ```json ... ``` fences, and JSON buried in prose.
    // -------------------------------------------------------------------------

    private function extract_json($text) {
        // 1. Direct parse — works when response_format: json_object is honoured
        $parsed = json_decode($text, true);
        if (is_array($parsed)) {
            return $parsed;
        }

        // 2. Strip markdown code fences (```json ... ``` or ``` ... ```)
        if (preg_match('/```(?:json)?\s*([\s\S]+?)\s*```/i', $text, $matches)) {
            $parsed = json_decode($matches[1], true);
            if (is_array($parsed)) {
                return $parsed;
            }
        }

        // 3. Grab the first complete {...} block found in the text
        if (preg_match('/\{[\s\S]+\}/u', $text, $matches)) {
            $parsed = json_decode($matches[0], true);
            if (is_array($parsed)) {
                return $parsed;
            }
        }

        return null;
    }
}

new MedicalReportTranslator();
