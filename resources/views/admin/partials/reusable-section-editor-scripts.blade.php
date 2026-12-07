<script>
document.querySelectorAll('[data-layout-select]').forEach((select) => {
    const recommendation = document.getElementById(select.getAttribute('aria-describedby'));
    const updateRecommendation = (option = select.selectedOptions[0]) => {
        if (recommendation) {
            recommendation.textContent = option?.dataset.recommendation || 'Hover over a layout for a quick recommendation.';
        }
    };

    select.addEventListener('change', () => updateRecommendation());
    select.addEventListener('input', () => updateRecommendation());
    select.addEventListener('focus', () => updateRecommendation());
    select.addEventListener('mouseover', (event) => {
        if (event.target instanceof HTMLOptionElement) updateRecommendation(event.target);
    });
});

document.querySelectorAll('[data-repeater]').forEach((group) => {
    const list = group.querySelector('.service-repeater-items');
    const template = group.querySelector('[data-repeater-template]');
    let nextIndex = list?.querySelectorAll('.service-repeater-item').length || 0;

    group.querySelector('[data-add-item]')?.addEventListener('click', () => {
        if (!list || !template) return;
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex++));
    });
    group.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove-item]')) event.target.closest('.service-repeater-item')?.remove();
    });
});

const stageContainerSelector = @json($stageContainerSelector);
const uploadMediaEndpoint = @json($uploadMediaUrl);
const addSectionForm = document.getElementById('add-section-form');
const sectionTypeSelect = addSectionForm?.querySelector('select[name="section_type"]');
const sectionFieldsContainer = addSectionForm?.querySelector('[data-add-section-fields]');
const addSectionSubmit = addSectionForm?.querySelector('[data-add-section-submit]');
const sectionOrderContainer = addSectionForm?.querySelector('.service-add-section-order');
const sectionPositionInput = addSectionForm?.querySelector('[name="sort_order"]');
const hasExistingFaq = @json((bool) ($hasExistingFaq ?? false));
const sectionPreviewButton = document.querySelector('[data-preview-section]');
const insertionPreview = document.querySelector('[data-insertion-preview]');
const insertionPreviewContent = insertionPreview?.querySelector('[data-insertion-content]');
const sectionPreviewDialog = document.querySelector('[data-section-preview-modal]');
const sectionPreviewDialogContent = sectionPreviewDialog?.querySelector('[data-section-preview-content]');
const sectionPreviewDialogTitle = sectionPreviewDialog?.querySelector('[data-section-preview-title]');
const sectionPreviewDialogPosition = sectionPreviewDialog?.querySelector('[data-section-preview-position]');
let sectionPreviewRequestId = 0;
let sectionFieldId = 0;

const updatePreviewDialogPosition = () => {
    if (sectionPreviewDialog?.open && sectionPreviewDialogPosition) {
        sectionPreviewDialogPosition.textContent = `Insert at position ${sectionPositionInput?.value || '1'}`;
    }
};
sectionPositionInput?.addEventListener('input', updatePreviewDialogPosition);
sectionPositionInput?.addEventListener('change', updatePreviewDialogPosition);

const customPresets = {
    hero: {
        schema: [],
        values: {},
        html: `<section class="custom-hero-banner">
  <div class="custom-hero-container">
    <div class="custom-hero-content">
      <span class="custom-badge">CUSTOM DESIGN ENGINE</span>
      <h2 class="custom-title">Build Anything With Raw HTML & CSS</h2>
      <p class="custom-description">Create bespoke sections with full design freedom. Upload images, write custom styles, and build high-converting layouts.</p>
      <div class="custom-actions">
        <a href="/contact#contact" class="custom-btn">Get Started Today <i class="fa-solid fa-arrow-right"></i></a>
      </div>
    </div>
    <div class="custom-hero-media">
      <div class="custom-image-card">
        <img src="/assets/images/retrotech-mark.png" alt="Section Banner" class="custom-banner-img">
        <div class="custom-floating-tag">
          <i class="fa-solid fa-bolt"></i> 100% Fully Customizable
        </div>
      </div>
    </div>
  </div>
</section>`,
        css: `.custom-hero-banner {
  padding: clamp(3rem, 6vw, 5rem) 1.5rem;
  background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 50%, #f4fbf7 100%);
  border-radius: 24px;
  margin: 1.5rem auto;
  max-width: 1240px;
  box-shadow: 0 10px 30px -10px rgba(22, 101, 52, 0.08);
  font-family: 'Inter', sans-serif;
  color: #1e293b;
}

.custom-hero-container {
  display: grid;
  grid-template-columns: 1.15fr 0.85fr;
  align-items: center;
  gap: 3rem;
}

.custom-badge {
  display: inline-block;
  padding: 6px 14px;
  border-radius: 100px;
  background: #dcfce7;
  color: #15803d;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  margin-bottom: 1.25rem;
}

.custom-title {
  font-size: clamp(2rem, 3.8vw, 3.2rem);
  font-weight: 800;
  line-height: 1.2;
  color: #0f172a;
  margin-bottom: 1.25rem;
  letter-spacing: -0.02em;
}

.custom-description {
  font-size: 1.1rem;
  line-height: 1.7;
  color: #475569;
  margin-bottom: 2rem;
}

.custom-btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 14px 28px;
  background: #166534;
  color: #ffffff;
  border-radius: 12px;
  font-weight: 600;
  font-size: 1rem;
  text-decoration: none;
  transition: all 0.25s ease;
  box-shadow: 0 4px 14px rgba(22, 101, 52, 0.25);
}

.custom-btn:hover {
  background: #14532d;
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(22, 101, 52, 0.35);
}

.custom-hero-media {
  display: flex;
  justify-content: center;
  position: relative;
}

.custom-image-card {
  position: relative;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.12);
  background: #ffffff;
  border: 1px solid #e2e8f0;
}

.custom-banner-img {
  width: 100%;
  height: auto;
  display: block;
  object-fit: cover;
}

.custom-floating-tag {
  position: absolute;
  bottom: 16px;
  left: 16px;
  background: rgba(15, 23, 42, 0.85);
  backdrop-filter: blur(8px);
  color: #ffffff;
  padding: 8px 14px;
  border-radius: 30px;
  font-size: 0.85rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
}

.custom-floating-tag i {
  color: #4ade80;
}

@media (max-width: 900px) {
  .custom-hero-container {
    grid-template-columns: 1fr;
    gap: 2.5rem;
    text-align: center;
  }
  .custom-hero-media {
    order: -1;
  }
  .custom-btn {
    margin: 0 auto;
  }
}`,
        js: `console.log('Hero loaded');`
    },
    cards: {
        schema: [],
        values: {},
        html: `<section class="custom-cards-section">
  <div class="custom-cards-container">
    <div class="custom-cards-header">
      <span class="custom-cards-badge">WHY CHOOSE US</span>
      <h2 class="custom-cards-title">Engineered For Peak Performance</h2>
      <p class="custom-cards-subtitle">Every solution is built with high-velocity architecture, security, and measurable ROI.</p>
    </div>
    <div class="custom-cards-grid">
      <div class="custom-feature-card">
        <div class="custom-card-icon"><i class="fa-solid fa-gauge-high"></i></div>
        <h3>Ultra-Fast Performance</h3>
        <p>Sub-second response times and optimized core web vitals for maximum user retention.</p>
      </div>
      <div class="custom-feature-card is-featured">
        <div class="custom-card-icon"><i class="fa-solid fa-shield-halved"></i></div>
        <h3>Enterprise Security</h3>
        <p>Zero-trust architecture, automated threat scanning, and robust end-to-end data encryption.</p>
      </div>
      <div class="custom-feature-card">
        <div class="custom-card-icon"><i class="fa-solid fa-robot"></i></div>
        <h3>24/7 Intelligent Automation</h3>
        <p>Seamless automated workflows and conversational bots that generate and qualify leads around the clock.</p>
      </div>
    </div>
  </div>
</section>`,
        css: `.custom-cards-section {
  padding: clamp(3rem, 6vw, 5rem) 1.5rem;
  background: #f8fafc;
  border-radius: 24px;
  margin: 1.5rem auto;
  max-width: 1240px;
  font-family: 'Inter', sans-serif;
  color: #1e293b;
}
.custom-cards-container {
  max-width: 1140px;
  margin: 0 auto;
}
.custom-cards-header {
  text-align: center;
  max-width: 680px;
  margin: 0 auto 3rem;
}
.custom-cards-badge {
  display: inline-block;
  padding: 6px 14px;
  border-radius: 100px;
  background: #e0f2fe;
  color: #047857;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  margin-bottom: 1rem;
}
.custom-cards-title {
  font-size: clamp(2rem, 3.5vw, 2.75rem);
  font-weight: 800;
  color: #0f172a;
  line-height: 1.25;
  margin-bottom: 1rem;
  letter-spacing: -0.02em;
}
.custom-cards-subtitle {
  font-size: 1.05rem;
  color: #64748b;
  line-height: 1.6;
}
.custom-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 1.75rem;
}
.custom-feature-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 2.25rem 1.75rem;
  transition: all 0.3s ease;
  position: relative;
}
.custom-feature-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 16px 32px -10px rgba(0, 0, 0, 0.08);
  border-color: #cbd5e1;
}
.custom-feature-card.is-featured {
  border-color: #86efac;
  background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 100%);
  box-shadow: 0 12px 28px -10px rgba(22, 101, 52, 0.12);
}
.custom-card-icon {
  width: 54px;
  height: 54px;
  border-radius: 14px;
  background: #166534;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.35rem;
  margin-bottom: 1.5rem;
}
.custom-feature-card.is-featured .custom-card-icon {
  background: #15803d;
}
.custom-feature-card h3 {
  font-size: 1.3rem;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 0.75rem;
}
.custom-feature-card p {
  font-size: 0.98rem;
  line-height: 1.65;
  color: #64748b;
}`,
        js: `console.log('Cards grid loaded');`
    },
    cta: {
        schema: [],
        values: {},
        html: `<section class="custom-cta-section">
  <div class="custom-cta-container">
    <div class="custom-cta-content">
      <h2 class="custom-cta-title">Ready To Accelerate Your Growth?</h2>
      <p class="custom-cta-text">Join 500+ fast-growing enterprises scaling with our engineering and growth stack.</p>
      <div class="custom-cta-action">
        <a href="/contact#contact" class="custom-cta-button">Schedule Free Strategy Call <i class="fa-solid fa-arrow-right"></i></a>
      </div>
      <p class="custom-cta-highlight"><i class="fa-solid fa-circle-check"></i> 100% Free Consultation • No Commitment</p>
    </div>
  </div>
</section>`,
        css: `.custom-cta-section {
  padding: clamp(3.5rem, 7vw, 5.5rem) 1.5rem;
  background: linear-gradient(135deg, #0f291e 0%, #174c31 60%, #15803d 100%);
  border-radius: 24px;
  margin: 1.5rem auto;
  max-width: 1240px;
  text-align: center;
  color: #ffffff;
  font-family: 'Inter', sans-serif;
  box-shadow: 0 20px 40px -15px rgba(15, 41, 30, 0.4);
}
.custom-cta-container {
  max-width: 780px;
  margin: 0 auto;
}
.custom-cta-title {
  font-size: clamp(2.2rem, 4.2vw, 3.4rem);
  font-weight: 800;
  line-height: 1.2;
  letter-spacing: -0.02em;
  margin-bottom: 1.25rem;
}
.custom-cta-text {
  font-size: 1.15rem;
  line-height: 1.7;
  color: #d1fae5;
  margin-bottom: 2.25rem;
}
.custom-cta-button {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  padding: 16px 36px;
  background: #ffffff;
  color: #14532d;
  font-size: 1.05rem;
  font-weight: 700;
  border-radius: 14px;
  text-decoration: none;
  transition: all 0.25s ease;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25);
}
.custom-cta-button:hover {
  background: #f0fdf4;
  transform: translateY(-2px);
  box-shadow: 0 14px 30px -5px rgba(0, 0, 0, 0.35);
}
.custom-cta-highlight {
  margin-top: 1.5rem;
  font-size: 0.9rem;
  color: #a7f3d0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}`,
        js: `console.log('CTA banner loaded');`
    },
    blank: {
        schema: [],
        values: {},
        html: `<section class="custom-blank-section">
  <div class="custom-blank-container">
    <h2>Custom Section Heading</h2>
    <p>Design your custom layout with raw HTML, CSS and JavaScript.</p>
  </div>
</section>`,
        css: `.custom-blank-section {
  padding: 60px 20px;
  text-align: center;
  background: #ffffff;
  border: 1px dashed #cbd5e1;
  border-radius: 16px;
  margin: 20px auto;
  max-width: 1200px;
  font-family: 'Inter', sans-serif;
}
.custom-blank-section h2 {
  font-size: 2rem;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 12px;
}
.custom-blank-section p {
  color: #64748b;
  font-size: 1.05rem;
}`,
        js: `// Custom JavaScript\n`
    }
};

const insertIntoHtml = (root, snippet) => {
    if (!root) return;
    const htmlTextarea = root.querySelector('textarea[name$="[html]"]');
    if (!htmlTextarea) return;
    const start = htmlTextarea.selectionStart ?? htmlTextarea.value.length;
    const end = htmlTextarea.selectionEnd ?? htmlTextarea.value.length;
    const text = htmlTextarea.value;
    htmlTextarea.value = text.substring(0, start) + snippet + text.substring(end);
    htmlTextarea.focus();
    htmlTextarea.selectionStart = htmlTextarea.selectionEnd = start + snippet.length;
    htmlTextarea.dispatchEvent(new Event('input', { bubbles: true }));
};

const createCustomFieldControl = (row, prefix, key, type, value = '') => {
    const container = row.querySelector('[data-custom-value]');
    if (!container) return;
    const prior = container.querySelector('[data-existing-value]')?.value ?? '';
    container.replaceChildren();
    const fieldName = `${prefix}[values][${key}]`;

    if (type === 'paragraph') {
        const input = document.createElement('textarea');
        input.name = fieldName;
        input.rows = 2;
        input.value = value;
        input.placeholder = 'Enter text';
        container.appendChild(input);
    } else if (type === 'image' || type === 'video') {
        const existing = document.createElement('input');
        existing.type = 'hidden';
        existing.name = `${prefix}[existing_values][${key}]`;
        existing.value = prior || value;
        existing.dataset.existingValue = '';
        container.appendChild(existing);

        const input = document.createElement('input');
        input.type = 'file';
        input.name = fieldName;
        input.accept = type === 'image' ? 'image/jpeg,image/png,image/webp,image/gif,image/svg+xml' : 'video/mp4,video/webm,video/ogg';
        input.required = !(prior || value);
        container.appendChild(input);
    } else {
        const input = document.createElement('input');
        input.type = type === 'link' ? 'url' : 'text';
        input.name = fieldName;
        input.value = value;
        input.placeholder = type === 'link' ? 'https://example.com' : 'Enter value';
        container.appendChild(input);
    }
};

const mountCustomBuilder = (root) => {
    if (!root || root.dataset.mounted === 'true') return;
    root.dataset.mounted = 'true';
    const prefix = root.dataset.prefix || 'content';
    let schema = [];
    let values = {};
    try {
        schema = JSON.parse(root.dataset.schema || '[]');
        values = JSON.parse(root.dataset.values || '{}');
    } catch (error) {
        schema = [];
    }
    const list = root.querySelector('[data-custom-fields]');
    const fileInput = root.querySelector('.csb-upload-file-input');
    const mediaStatus = root.querySelector('[data-media-status]');
    const mediaGallery = root.querySelector('[data-media-gallery]');

    root.querySelectorAll('.csb-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetTab = btn.dataset.tab;
            root.querySelectorAll('.csb-tab-btn').forEach(b => b.classList.toggle('is-active', b === btn));
            root.querySelectorAll('.csb-pane').forEach(pane => {
                const isMatch = pane.dataset.pane === targetTab;
                pane.hidden = !isMatch;
                pane.classList.toggle('is-active', isMatch);
            });
        });
    });

    const addMediaCard = (url, filename) => {
        if (!mediaGallery) return;
        if (mediaGallery.querySelector(`[data-url="${url}"]`)) return;

        const card = document.createElement('div');
        card.className = 'csb-media-card';
        card.dataset.url = url;
        card.innerHTML = `
            <img src="${url}" alt="${filename}" class="csb-media-thumb">
            <div class="csb-media-details">
                <span class="csb-media-name" title="${filename}">${filename}</span>
                <span class="csb-media-url">${url}</span>
            </div>
            <div class="csb-media-actions">
                <button type="button" class="csb-insert-img-btn" title="Insert image tag into HTML editor">
                    <i class="fa-solid fa-plus"></i> Insert into HTML
                </button>
                <button type="button" class="csb-copy-url-btn" title="Copy image URL">
                    <i class="fa-regular fa-copy"></i> Copy URL
                </button>
            </div>
        `;
        card.querySelector('.csb-insert-img-btn').addEventListener('click', () => {
            insertIntoHtml(root, `<img src="${url}" alt="${filename}" class="custom-img" />\n`);
            const htmlTabBtn = root.querySelector('.csb-tab-btn[data-tab="html"]');
            htmlTabBtn?.click();
        });
        card.querySelector('.csb-copy-url-btn').addEventListener('click', (e) => {
            navigator.clipboard?.writeText(url);
            const btn = e.currentTarget;
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied!';
            setTimeout(() => { btn.innerHTML = '<i class="fa-regular fa-copy"></i> Copy URL'; }, 1500);
        });
        mediaGallery.prepend(card);
    };

    Object.entries(values).forEach(([, val]) => {
        if (typeof val === 'string' && val.match(/\.(jpg|jpeg|png|webp|gif|svg)/i)) {
            const url = val.startsWith('http') || val.startsWith('/') ? val : (val.startsWith('assets/') ? `/${val}` : `/storage/${val}`);
            addMediaCard(url, val.split('/').pop());
        }
    });
    addMediaCard('/assets/images/retrotech-mark.png', 'retrotech-mark.png');

    fileInput?.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file) return;
        if (mediaStatus) {
            mediaStatus.hidden = false;
            mediaStatus.textContent = `Uploading ${file.name}…`;
            mediaStatus.className = 'csb-media-status is-uploading';
        }

        const formData = new FormData();
        formData.append('image', file);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || addSectionForm?.querySelector('input[name="_token"]')?.value
            || '';
        formData.append('_token', csrfToken);

        try {
            const res = await fetch(uploadMediaEndpoint, {
                method: 'POST',
                body: formData,
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.error || 'Upload failed');
            if (mediaStatus) {
                mediaStatus.hidden = false;
                mediaStatus.textContent = `✓ Uploaded ${json.filename} successfully!`;
                mediaStatus.className = 'csb-media-status is-success';
                setTimeout(() => { mediaStatus.hidden = true; }, 3000);
            }
            addMediaCard(json.url, json.filename);
            fileInput.value = '';
        } catch (err) {
            if (mediaStatus) {
                mediaStatus.hidden = false;
                mediaStatus.textContent = err.message || 'Image upload failed. Please try again.';
                mediaStatus.className = 'csb-media-status is-error';
            }
        }
    });

    root.querySelectorAll('[data-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const presetKey = btn.dataset.preset;
            const preset = customPresets[presetKey];
            if (!preset) return;
            const htmlArea = root.querySelector('textarea[name$="[html]"]');
            const cssArea = root.querySelector('textarea[name$="[css]"]');
            const jsArea = root.querySelector('textarea[name$="[js]"]');
            if (htmlArea) htmlArea.value = preset.html;
            if (cssArea) cssArea.value = preset.css;
            if (jsArea) jsArea.value = preset.js;
            root.querySelector('.csb-tab-btn[data-tab="html"]')?.click();
        });
    });

    root.querySelectorAll('textarea').forEach((textarea) => {
        if (textarea.dataset.tabIndented) return;
        textarea.dataset.tabIndented = 'true';
        textarea.addEventListener('keydown', (e) => {
            if (e.key === 'Tab') {
                e.preventDefault();
                const start = textarea.selectionStart;
                const end = textarea.selectionEnd;
                textarea.value = textarea.value.substring(0, start) + '  ' + textarea.value.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + 2;
            }
        });
    });

    const addRow = (field = {}, position = list?.children.length || 0) => {
        if (!list) return;
        const row = document.createElement('div');
        row.className = 'csb-field-row';
        row.innerHTML = `
            <div class="csb-field-col">
                <label>Tag name</label>
                <input name="${prefix}[schema][${position}][key]" value="${field.key || 'tag_' + (position + 1)}" placeholder="heading" required>
            </div>
            <div class="csb-field-col">
                <label>Label</label>
                <input name="${prefix}[schema][${position}][label]" value="${field.label || ''}" placeholder="Main Heading" required>
            </div>
            <div class="csb-field-col">
                <label>Type</label>
                <select name="${prefix}[schema][${position}][type]">
                    <option value="heading" ${field.type === 'heading' ? 'selected' : ''}>Heading</option>
                    <option value="paragraph" ${field.type === 'paragraph' ? 'selected' : ''}>Paragraph</option>
                    <option value="text" ${field.type === 'text' ? 'selected' : ''}>Short text</option>
                    <option value="image" ${field.type === 'image' ? 'selected' : ''}>Image upload</option>
                    <option value="link" ${field.type === 'link' ? 'selected' : ''}>Link</option>
                </select>
            </div>
            <div class="csb-field-col csb-field-col-val" data-custom-value></div>
            <button type="button" class="csb-remove-btn" title="Remove field"><i class="fa-solid fa-xmark"></i></button>
        `;
        row.querySelector('.csb-remove-btn').addEventListener('click', () => row.remove());
        list.appendChild(row);
        createCustomFieldControl(row, prefix, field.key || 'tag_' + (position + 1), field.type || 'heading', values[field.key] || '');
    };

    schema.forEach((field, index) => addRow(field, index));
    root.querySelector('[data-add-custom-field]')?.addEventListener('click', () => addRow());
};

const renderCustomBuilder = (defaults = null) => {
    sectionFieldsContainer.replaceChildren();
    const root = document.createElement('div');
    root.className = 'service-field-full custom-section-builder';
    root.dataset.customBuilder = '';
    root.dataset.prefix = 'content';

    const initialSchema = defaults?.schema || [];
    const initialValues = defaults?.values || {};
    const initialHtml = defaults?.html ?? customPresets.hero.html;
    const initialCss = defaults?.css ?? customPresets.hero.css;
    const initialJs = defaults?.js ?? customPresets.hero.js;

    root.dataset.schema = JSON.stringify(initialSchema);
    root.dataset.values = JSON.stringify(initialValues);

    root.innerHTML = `
        <div class="csb-toolbar">
            <div class="csb-toolbar-info">
                <span class="csb-badge"><i class="fa-solid fa-code"></i> Custom Section Builder</span>
                <span class="csb-hint">Write raw HTML & CSS below, or click a template to start:</span>
            </div>
            <div class="csb-presets">
                <button type="button" class="csb-preset-btn" data-preset="hero" title="Load Hero Banner"><i class="fa-solid fa-star"></i> Hero Banner</button>
                <button type="button" class="csb-preset-btn" data-preset="cards" title="Load 3-Card Grid"><i class="fa-solid fa-grip"></i> 3-Card Grid</button>
                <button type="button" class="csb-preset-btn" data-preset="cta" title="Load Gradient CTA"><i class="fa-solid fa-bullhorn"></i> Gradient CTA</button>
                <button type="button" class="csb-preset-btn" data-preset="blank" title="Start with clean blank canvas"><i class="fa-regular fa-file"></i> Blank Canvas</button>
            </div>
        </div>

        <div class="csb-tabs">
            <button type="button" class="csb-tab-btn is-active" data-tab="html">
                <i class="fa-brands fa-html5" style="color: #047857;"></i> HTML Layout
            </button>
            <button type="button" class="csb-tab-btn" data-tab="css">
                <i class="fa-brands fa-css3-alt" style="color: #047857;"></i> Custom CSS
            </button>
            <button type="button" class="csb-tab-btn" data-tab="js">
                <i class="fa-brands fa-js" style="color: #059669;"></i> JavaScript
            </button>
            <button type="button" class="csb-tab-btn" data-tab="media">
                <i class="fa-solid fa-photo-film" style="color: #166534;"></i> Upload Images & Media
            </button>
            <button type="button" class="csb-tab-btn" data-tab="vars">
                <i class="fa-solid fa-sliders" style="color: #64748b;"></i> Dynamic Fields (Optional)
            </button>
        </div>

        <div class="csb-pane is-active" data-pane="html">
            <div class="csb-pane-header">
                <label><i class="fa-brands fa-html5" style="color: #047857;"></i> HTML Code</label>
                <span class="csb-pane-tip">Press <strong>[Tab]</strong> to indent. Real content can be written directly inside HTML tags.</span>
            </div>
            <textarea name="content[html]" class="csb-code-textarea" rows="12" spellcheck="false" placeholder="<!-- Write your raw HTML here -->" required></textarea>
        </div>

        <div class="csb-pane" data-pane="css" hidden>
            <div class="csb-pane-header">
                <label><i class="fa-brands fa-css3-alt" style="color: #047857;"></i> CSS Styles</label>
                <span class="csb-pane-tip">Styles written here are automatically scoped to this section.</span>
            </div>
            <textarea name="content[css]" class="csb-code-textarea" rows="12" spellcheck="false" placeholder="/* Write custom CSS rules here */"></textarea>
        </div>

        <div class="csb-pane" data-pane="js" hidden>
            <div class="csb-pane-header">
                <label><i class="fa-brands fa-js" style="color: #059669;"></i> JavaScript Code (Optional)</label>
                <span class="csb-pane-tip">Runs automatically when the section loads. Access dynamic data at <code>window.sectionData</code>.</span>
            </div>
            <textarea name="content[js]" class="csb-code-textarea" rows="8" spellcheck="false" placeholder="// Optional JavaScript"></textarea>
        </div>

        <div class="csb-pane" data-pane="media" hidden>
            <div class="csb-media-uploader">
                <div class="csb-upload-dropzone">
                    <i class="fa-solid fa-cloud-arrow-up csb-upload-icon"></i>
                    <div class="csb-upload-prompt">
                        <strong>Choose an image to upload from your computer</strong>
                        <span>Supports JPG, PNG, WEBP, GIF, SVG (up to 20MB)</span>
                    </div>
                    <input type="file" class="csb-upload-file-input" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml">
                </div>
                <div class="csb-media-status" data-media-status hidden></div>
                <div class="csb-media-gallery" data-media-gallery></div>
            </div>
        </div>

        <div class="csb-pane" data-pane="vars" hidden>
            <div class="csb-fields-panel">
                <div class="csb-fields-header">
                    <p>Define dynamic variables (e.g. <code>@{{ heading }}</code>) to bind inputs. If not needed, you can simply write text directly in the HTML tab.</p>
                    <button type="button" class="service-section-preview-button csb-add-field-btn" data-add-custom-field>
                        <i class="fa-solid fa-plus"></i> Add field
                    </button>
                </div>
                <div data-custom-fields class="csb-fields-list"></div>
            </div>
        </div>
    `;

    const htmlArea = root.querySelector('textarea[name="content[html]"]');
    const cssArea = root.querySelector('textarea[name="content[css]"]');
    const jsArea = root.querySelector('textarea[name="content[js]"]');
    if (htmlArea) htmlArea.value = initialHtml;
    if (cssArea) cssArea.value = initialCss;
    if (jsArea) jsArea.value = initialJs;

    sectionFieldsContainer.appendChild(root);
    mountCustomBuilder(root);
};

document.querySelectorAll('[data-custom-builder]').forEach(mountCustomBuilder);

const placeInsertionPreview = () => {
    const container = document.querySelector(stageContainerSelector);
    if (!container || !insertionPreview || !sectionPositionInput || insertionPreview.hidden) return;
    const sections = Array.from(container.querySelectorAll(':scope > .service-editor-section:not(.service-editor-insertion-preview)'));
    const position = Math.max(1, Math.min(sections.length + 1, Number(sectionPositionInput.value || sections.length + 1)));
    sectionPositionInput.value = position;
    sectionPositionInput.max = sections.length + 1;
    const hint = sectionPositionInput.parentElement.querySelector('small');
    if (hint) hint.textContent = `Choose 1–${sections.length + 1}. Existing sections shift down.`;
    insertionPreview.querySelector('[data-insertion-position]').textContent = position;
    container.insertBefore(insertionPreview, sections[position - 1] || null);
    document.querySelector('[data-no-sections]')?.setAttribute('hidden', 'hidden');
};

sectionPositionInput?.addEventListener('input', placeInsertionPreview);
sectionPositionInput?.addEventListener('change', placeInsertionPreview);

const makeSectionField = (key, field, name, value = '') => {
    const wrapper = document.createElement('div');
    wrapper.className = 'service-field';
    if (['textarea', 'richtext', 'image'].includes(field.type)) wrapper.classList.add('service-field-full');
    const label = document.createElement('label');
    label.textContent = field.label || key.replaceAll('_', ' ');
    const fieldId = `add-section-field-${++sectionFieldId}`;
    label.htmlFor = fieldId;
    wrapper.appendChild(label);
    let control;
    if (field.type === 'textarea' || field.type === 'richtext') {
        control = document.createElement('textarea');
        control.value = value ?? '';
    } else if (field.type === 'select') {
        control = document.createElement('select');
        Object.entries(field.options || {}).forEach(([optionValue, optionLabel]) => {
            const option = document.createElement('option');
            option.value = optionValue;
            option.textContent = optionLabel;
            option.selected = String(value) === String(optionValue);
            control.appendChild(option);
        });
    } else {
        control = document.createElement('input');
        control.type = field.type === 'image' ? 'file' : 'text';
        if (field.type === 'image') control.accept = 'image/jpeg,image/png,image/webp,image/gif';
        else control.value = value ?? '';
    }
    control.name = name;
    control.id = fieldId;
    wrapper.appendChild(control);
    return wrapper;
};

const renderSectionFields = (fields, defaults) => {
    sectionFieldsContainer.replaceChildren();
    Object.entries(fields || {}).forEach(([key, field]) => {
        if (field.type !== 'repeater') {
            sectionFieldsContainer.appendChild(makeSectionField(key, field, `content[${key}]`, defaults?.[key] ?? ''));
            return;
        }
        const group = document.createElement('div');
        group.className = 'service-field service-field-full service-add-repeater';
        const groupLabel = document.createElement('label');
        groupLabel.textContent = field.label || key.replaceAll('_', ' ');
        group.appendChild(groupLabel);
        const rows = document.createElement('div');
        rows.className = 'service-repeater-items';
        const appendRow = (rowData = {}) => {
            const row = document.createElement('div');
            row.className = 'service-repeater-item';
            Object.entries(field.fields || {}).forEach(([childKey, childField]) => {
                row.appendChild(makeSectionField(childKey, childField, `content[${key}][${rows.children.length}][${childKey}]`, rowData?.[childKey] ?? ''));
            });
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'service-add-repeater-remove';
            remove.setAttribute('aria-label', 'Remove item');
            remove.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
            remove.addEventListener('click', () => {
                row.remove();
                Array.from(rows.children).forEach((item, index) => item.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace(new RegExp(`(content|existing_images)\\[${key}\\]\\[\\d+\\]`), (_, prefix) => `${prefix}[${key}][${index}]`);
                }));
            });
            row.appendChild(remove);
            rows.appendChild(row);
        };
        (defaults?.[key] || []).forEach(appendRow);
        const add = document.createElement('button');
        add.type = 'button';
        add.className = 'service-section-preview-button service-add-repeater-button';
        add.textContent = 'Add item';
        add.addEventListener('click', () => appendRow());
        group.append(rows, add);
        sectionFieldsContainer.appendChild(group);
    });
    sectionFieldsContainer.hidden = false;
};

sectionTypeSelect?.addEventListener('change', async () => {
    const type = sectionTypeSelect.value;
    sectionPreviewRequestId++;
    if (sectionPreviewDialog?.open) sectionPreviewDialog.close();
    sectionFieldsContainer.replaceChildren();
    sectionFieldsContainer.hidden = !type;
    sectionFieldsContainer.textContent = type ? 'Loading fields…' : '';
    if (sectionPreviewButton) sectionPreviewButton.disabled = true;
    if (addSectionSubmit) addSectionSubmit.disabled = true;
    if (!type) return;
    try {
        const url = sectionPreviewButton.dataset.previewUrl.replace('__template__', encodeURIComponent(type));
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Template fields could not be loaded.');
        const result = await response.json();
        if (sectionTypeSelect.value !== type) return;
        if (result.customBuilder) renderCustomBuilder(result.defaults);
        else renderSectionFields(result.fields, result.defaults);
        if (insertionPreview) {
            insertionPreview.hidden = false;
            insertionPreviewContent.innerHTML = '<p class="service-editor-insertion-empty">Fill in the fields, then select Preview layout to see it here.</p>';
            placeInsertionPreview();
        }
        if (hasExistingFaq && ['faq', 'seo_faq'].includes(type)) {
            const infoBanner = document.createElement('div');
            infoBanner.style.cssText = 'padding: 10px 14px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; color: #166534; font-size: 0.85rem; margin-bottom: 1rem;';
            infoBanner.innerHTML = '<i class="fa-solid fa-circle-info"></i> <strong>Existing FAQ section found:</strong> Questions added here will be appended directly to the existing FAQ list on this page.';
            sectionFieldsContainer.prepend(infoBanner);
            if (addSectionSubmit) addSectionSubmit.textContent = 'Add to existing FAQ';
            if (sectionOrderContainer) sectionOrderContainer.style.display = 'none';
        } else {
            if (addSectionSubmit) addSectionSubmit.textContent = 'Add section';
            if (sectionOrderContainer) sectionOrderContainer.style.display = '';
        }
        if (sectionPreviewButton) sectionPreviewButton.disabled = false;
        if (addSectionSubmit) addSectionSubmit.disabled = false;
    } catch (error) {
        sectionFieldsContainer.textContent = 'The fields for this layout could not be loaded. Please choose it again.';
    }
});

sectionPreviewButton?.addEventListener('click', async () => {
    const selectedType = sectionTypeSelect?.value;
    if (!selectedType || !sectionPreviewDialog || !sectionPreviewDialogContent) return;

    const requestId = ++sectionPreviewRequestId;
    const selectedLabel = sectionTypeSelect.selectedOptions[0]?.textContent?.trim() || 'Section';
    sectionPreviewDialogTitle.textContent = `${selectedLabel} preview`;
    sectionPreviewDialogPosition.textContent = `Insert at position ${sectionPositionInput?.value || '1'}`;
    sectionPreviewDialogContent.textContent = 'Loading preview…';
    if (!sectionPreviewDialog.open) sectionPreviewDialog.showModal();
    sectionPreviewButton.disabled = true;
    placeInsertionPreview();

    try {
        const url = sectionPreviewButton.dataset.previewUrl.replace('__template__', encodeURIComponent(selectedType));
        const response = await fetch(url, {
            method: 'POST',
            body: new FormData(addSectionForm),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) throw new Error('Preview could not be loaded.');
        const result = await response.json();
        if (requestId !== sectionPreviewRequestId || sectionTypeSelect.value !== selectedType) return;
        sectionPreviewDialogPosition.textContent = `Insert at position ${sectionPositionInput?.value || '1'}`;
        sectionPreviewDialogContent.innerHTML = result.html;
        if (insertionPreview) {
            insertionPreview.querySelector('[data-insertion-position]').textContent = sectionPositionInput?.value || '1';
            insertionPreviewContent.innerHTML = '<p class="service-editor-insertion-empty">The section preview is open in the preview window.</p>';
        }
    } catch (error) {
        if (requestId === sectionPreviewRequestId) {
            sectionPreviewDialogContent.textContent = 'Preview could not be loaded. Please try again.';
        }
    } finally {
        if (requestId === sectionPreviewRequestId) sectionPreviewButton.disabled = false;
    }
});

sectionPreviewDialog?.querySelector('[data-close-section-preview]')?.addEventListener('click', () => {
    sectionPreviewDialog.close();
});
sectionPreviewDialog?.addEventListener('click', (event) => {
    if (event.target === sectionPreviewDialog) sectionPreviewDialog.close();
});

const savedPagePreviewDialog = document.querySelector('[data-saved-page-preview]');
const savedPagePreviewFrame = savedPagePreviewDialog?.querySelector('[data-saved-page-preview-frame]');
document.querySelector('[data-open-saved-page-preview]')?.addEventListener('click', () => {
    if (!savedPagePreviewDialog || !savedPagePreviewFrame) return;
    if (!savedPagePreviewFrame.hasAttribute('src')) {
        savedPagePreviewFrame.src = savedPagePreviewFrame.dataset.src;
    }
    savedPagePreviewDialog.showModal();
});
savedPagePreviewDialog?.querySelector('[data-close-saved-page-preview]')?.addEventListener('click', () => {
    savedPagePreviewDialog.close();
});
savedPagePreviewDialog?.addEventListener('click', (event) => {
    if (event.target === savedPagePreviewDialog) savedPagePreviewDialog.close();
});
savedPagePreviewDialog?.addEventListener('close', () => {
    savedPagePreviewFrame?.removeAttribute('src');
});

const savePageForm = document.getElementById('save-page-form');
@if(session('page_saved'))
document.querySelectorAll('.service-editor-edit').forEach((editor) => { editor.open = false; });
@endif
document.querySelectorAll('[data-toggle-section]').forEach((button) => {
    button.addEventListener('click', () => {
        const section = button.closest('.service-editor-section');
        const collapsed = section?.classList.toggle('is-collapsed');
        button.setAttribute('aria-expanded', String(!collapsed));
        button.querySelector('span').textContent = collapsed ? 'Expand' : 'Collapse';
        button.querySelector('i').className = collapsed ? 'fa-solid fa-chevron-down' : 'fa-solid fa-chevron-up';
    });
});
document.querySelectorAll('[data-section-order]').forEach((input) => {
    const applySectionOrder = () => {
        const container = document.querySelector(stageContainerSelector);
        const sections = Array.from(container?.querySelectorAll(':scope > .service-editor-section:not(.service-editor-insertion-preview)') || []);
        const section = input.closest('.service-editor-section');
        if (!container || !section || !sections.length) return;

        const currentIndex = sections.indexOf(section);
        const requestedIndex = Math.max(0, Math.min(sections.length - 1, Number(input.value || 1) - 1));
        sections.splice(currentIndex, 1);
        sections.splice(requestedIndex, 0, section);
        sections.forEach((item, index) => {
            container.appendChild(item);
            const position = index + 1;
            const orderInput = item.querySelector('[data-section-order]');
            if (orderInput) {
                orderInput.value = position;
                orderInput.max = sections.length;
                const hint = orderInput.parentElement.querySelector('small');
                if (hint) hint.textContent = `Position 1–${sections.length}. Other sections shift to make room.`;
            }
            const label = item.querySelector('[data-section-position]');
            if (label) label.textContent = `Section ${position}`;
        });
        placeInsertionPreview();
    };
    input.addEventListener('change', applySectionOrder);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            applySectionOrder();
            input.blur();
        }
    });
});

const pendingSectionRemovals = new Set();
document.querySelectorAll('[data-remove-section]').forEach((button) => {
    button.addEventListener('click', () => {
        const section = button.closest('.service-editor-section');
        const sectionId = button.dataset.removeSection;
        const isPending = pendingSectionRemovals.has(sectionId);
        if (isPending) pendingSectionRemovals.delete(sectionId);
        else pendingSectionRemovals.add(sectionId);

        section?.classList.toggle('is-pending-removal', !isPending);
        button.setAttribute('aria-pressed', String(!isPending));
        button.innerHTML = isPending
            ? '<i class="fa-regular fa-trash-can" aria-hidden="true"></i> Remove'
            : '<i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Undo remove';
        const pendingLabel = section?.querySelector('[data-pending-label]');
        if (pendingLabel) pendingLabel.hidden = isPending;
    });
});

savePageForm?.addEventListener('submit', () => {
    const saveStatus = savePageForm.querySelector('[data-save-status]');
    if (saveStatus) saveStatus.textContent = 'Saving your page…';

    savePageForm.querySelectorAll('[name="removed_sections[]"]').forEach((input) => input.remove());
    savePageForm.querySelectorAll('[name="ordered_sections[]"]').forEach((input) => input.remove());
    document.querySelectorAll(`${stageContainerSelector} > .service-editor-section:not(.service-editor-insertion-preview)`).forEach((section) => {
        const orderInput = document.createElement('input');
        orderInput.type = 'hidden';
        orderInput.name = 'ordered_sections[]';
        orderInput.value = section.dataset.sectionToken || section.id.replace('section-', '');
        savePageForm.appendChild(orderInput);
    });
    pendingSectionRemovals.forEach((sectionId) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'removed_sections[]';
        input.value = sectionId;
        savePageForm.appendChild(input);
    });
});

const toggleAllBtn = document.getElementById('toggle-all-sections');
if (toggleAllBtn) {
    let allCollapsed = false;
    toggleAllBtn.addEventListener('click', () => {
        allCollapsed = !allCollapsed;
        document.querySelectorAll('.service-editor-section:not(.service-editor-insertion-preview)').forEach((sec) => {
            sec.classList.toggle('is-collapsed', allCollapsed);
            const btn = sec.querySelector('[data-toggle-section]');
            if (btn) {
                btn.setAttribute('aria-expanded', String(!allCollapsed));
                const span = btn.querySelector('span');
                if (span) span.textContent = allCollapsed ? 'Expand' : 'Collapse';
                const icon = btn.querySelector('i');
                if (icon) icon.className = allCollapsed ? 'fa-solid fa-chevron-down' : 'fa-solid fa-chevron-up';
            }
        });
        toggleAllBtn.innerHTML = allCollapsed
            ? '<i class="fa-solid fa-expand" aria-hidden="true"></i> <span>Expand all</span>'
            : '<i class="fa-solid fa-compress" aria-hidden="true"></i> <span>Collapse all</span>';
    });
}
</script>
