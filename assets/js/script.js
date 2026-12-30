document.addEventListener('DOMContentLoaded', function () {
    const fileInput = document.getElementById('file-upload');
    const imagePreviewContainer = document.getElementById('image-preview-container');
    const translateButton = document.getElementById('translate-button');
    const clearButton = document.getElementById('clear-button');
    const resultsContainer = document.getElementById('results-container');

    let uploadedImageBase64 = '';
    let uploadedImageMimeType = '';
    let isLoading = false;

    if (fileInput) {
        fileInput.addEventListener('change', handleImageUpload);
    }
    if (translateButton) {
        translateButton.addEventListener('click', processReport);
    }
    if (clearButton) {
        clearButton.addEventListener('click', handleClear);
    }

    function handleImageUpload(event) {
        const file = event.target.files[0];
        if (!file || !file.type.startsWith('image/')) {
            displayError("অনুগ্রহ করে একটি ছবি ফাইল (.jpg, .png, ইত্যাদি) আপলোড করুন।");
            clearImageState();
            return;
        }

        const reader = new FileReader();
        reader.onloadend = () => {
            const base64String = reader.result.split(',')[1];
            uploadedImageBase64 = base64String;
            uploadedImageMimeType = file.type;
            imagePreviewContainer.innerHTML = `<p class='text-sm text-gray-600 mb-2'>ফাইল: ${file.name}</p><img src="${reader.result}" alt="Uploaded Report Preview" class="max-w-full h-auto rounded-lg shadow-sm max-h-48 object-contain inline-block">`;
        };
        reader.onerror = () => {
            displayError("ছবি লোড করতে ব্যর্থ হয়েছে। আবার চেষ্টা করুন।");
            clearImageState();
        };
        reader.readAsDataURL(file);
    }

    function clearImageState() {
        uploadedImageBase64 = '';
        uploadedImageMimeType = '';
        if (imagePreviewContainer) imagePreviewContainer.innerHTML = '';
        if (fileInput) fileInput.value = '';
    }

    function handleClear() {
        clearImageState();
        if (resultsContainer) {
            resultsContainer.innerHTML = `<div class='bg-gray-50 p-6 rounded-lg text-center text-gray-500 border border-gray-200'><p>আপনার রিপোর্ট অনুবাদ করতে একটি ছবি আপলোড করুন।</p></div>`;
        }
        setLoading(false);
    }

    function setLoading(state) {
        isLoading = state;
        translateButton.disabled = state;
        clearButton.disabled = state;
        if (state) {
            translateButton.innerHTML = 'প্রসেস হচ্ছে...';
            translateButton.classList.add('bg-gray-400', 'cursor-not-allowed');
            translateButton.classList.remove('bg-[#21a95a]', 'hover:bg-green-700');
            resultsContainer.innerHTML = `<div class='flex items-center justify-center h-48'><div class='spinner h-12 w-12 border-4'></div><p class='ml-4 text-gray-600'>বিশ্লেষণ করা হচ্ছে...</p></div>`;
        } else {
            translateButton.innerHTML = 'বিশ্লেষণ করুন';
            translateButton.classList.remove('bg-gray-400', 'cursor-not-allowed');
            translateButton.classList.add('bg-[#21a95a]', 'hover:bg-green-700');
        }
    }

    function displayError(message) {
        resultsContainer.innerHTML = `<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative' role='alert'><strong class='font-bold'>ত্রুটি!</strong><span class='block sm:inline ml-2'>${message}</span></div>`;
    }

    function displayResults(data) {
        const original = data.originalText || '';
        const translation = data.translatedText || '';
        const explanation = data.explanation || '';
        if (original.includes("মেডিকেল ফাইল সম্পর্কিত কিছু পাওয়া যায়নি।")) {
            resultsContainer.innerHTML = `<div class='bg-gray-50 p-6 rounded-lg text-center text-gray-500 border border-gray-200'><p>${original}</p></div>`;
        } else {
            resultsContainer.innerHTML = `
                <div class='grid grid-cols-1 md:grid-cols-2 gap-4'>
                    <div class='bg-gray-50 p-4 rounded-lg border border-gray-200'>
                        <h3 class='text-lg font-medium text-gray-700 mb-2'>মূল ডায়াগনোসিস/মন্তব্য</h3>
                        <p class='text-gray-800 whitespace-pre-wrap'>${original}</p>
                    </div>
                    <div class='bg-gray-50 p-4 rounded-lg border border-gray-200'>
                        <h3 class='text-lg font-medium text-gray-700 mb-2'>অনুবাদ</h3>
                        <p class='text-gray-800 whitespace-pre-wrap'>${translation}</p>
                    </div>
                    <div class='md:col-span-2 bg-gray-50 p-4 rounded-lg border border-gray-200'>
                        <h3 class='text-lg font-medium text-gray-700 mb-2'>বিস্তারিত ব্যাখ্যা</h3>
                        <p class='text-gray-800 whitespace-pre-wrap'>${explanation}</p>
                    </div>
                </div>`;
        }
    }

    async function processReport() {
        if (!uploadedImageBase64) {
            displayError("বিশ্লেষণ করার জন্য অনুগ্রহ করে মেডিকেল সংক্রান্ত ছবি আপলোড করুন।");
            return;
        }
        setLoading(true);

        const formData = new FormData();
        formData.append('action', 'mrt_analyze_report');
        formData.append('nonce', mrt_ajax.nonce);
        formData.append('image_data', uploadedImageBase64);
        formData.append('mime_type', uploadedImageMimeType);

        try {
            const response = await fetch(mrt_ajax.ajax_url, {
                method: 'POST',
                body: formData
            });

            if (!response.ok) throw new Error(`Server Error: ${response.status} ${response.statusText}`);
            
            const result = await response.json();
            
            if (result.success) {
                displayResults(result.data);
            } else {
                throw new Error(result.data.message || "Unknown error occurred");
            }

        } catch (error) {
            console.error("Error processing report:", error);
            displayError("সার্ভার ব্যস্ত আছে, অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন। (" + error.message + ")");
        } finally {
            setLoading(false);
        }
    }
});
