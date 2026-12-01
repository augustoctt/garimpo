document.querySelectorAll('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});
const productForm = document.querySelector('form[enctype="multipart/form-data"]');
if (productForm) {
    if (!productForm.querySelector('input[name="image"]')) {
        const imageLabel = document.createElement('label');
        imageLabel.className = 'form-label mt-3';
        imageLabel.textContent = 'Imagem da peça';
        const imageInput = document.createElement('input');
        imageInput.className = 'form-control mb-3';
        imageInput.type = 'file';
        imageInput.name = 'image';
        imageInput.accept = 'image/jpeg,image/png,image/webp';
        const submitButton = productForm.querySelector('button[type="submit"], button:not([type])');
        if (submitButton) {
            productForm.insertBefore(imageLabel, submitButton);
            productForm.insertBefore(imageInput, submitButton);
        }
    }
    const originSelect = productForm.querySelector('select[name="origin"]');
    const consignmentFields = productForm.querySelectorAll('.consignment-fields');
    const updateConsignmentFields = () => {
        const isConsignment = originSelect?.value === 'Consignação';
        consignmentFields.forEach((field) => {
            field.classList.toggle('d-none', !isConsignment);
            field.querySelectorAll('input').forEach((input) => {
                input.required = isConsignment;
            });
        });
    };
    if (originSelect) {
        originSelect.addEventListener('change', updateConsignmentFields);
        updateConsignmentFields();
    }
}
document.querySelectorAll('[data-confirm]').forEach((button) => {
    button.addEventListener('click', (event) => {
        if (!window.confirm(button.dataset.confirm)) event.preventDefault();
    });
});
if (window.lucide) window.lucide.createIcons();

const themeToggle = document.querySelector('#theme-toggle');
if (themeToggle) {
    const updateThemeButton = () => {
        const isDark = document.documentElement.dataset.theme === 'dark';
        themeToggle.setAttribute('aria-label', isDark ? 'Ativar modo claro' : 'Ativar modo escuro');
        themeToggle.title = isDark ? 'Ativar modo claro' : 'Ativar modo escuro';
        themeToggle.innerHTML = `<i data-lucide="${isDark ? 'sun' : 'moon'}"></i>`;
        if (window.lucide) window.lucide.createIcons();
    };
    updateThemeButton();
    themeToggle.addEventListener('click', () => {
        const isDark = document.documentElement.dataset.theme !== 'dark';
        document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
        try {
            localStorage.setItem('garimpo-theme', isDark ? 'dark' : 'light');
        } catch (error) {
            // Keep the theme active for this page even when storage is unavailable.
        }
        updateThemeButton();
    });
}

const copySupplierLinkButton = document.querySelector('#copy-supplier-link');
if (copySupplierLinkButton) {
    copySupplierLinkButton.addEventListener('click', async() => {
        const linkInput = document.querySelector('#supplier-link');
        const status = document.querySelector('#supplier-link-status');
        try {
            await navigator.clipboard.writeText(linkInput.value);
            status.textContent = 'Link copiado. Envie para o consignante.';
        } catch (error) {
            linkInput.focus();
            linkInput.select();
            status.textContent = 'Não foi possível copiar automaticamente. Selecione e copie o link.';
        }
    });
}

const categoryIcons = {
    '100': 'shirt',
    '200': 'footprints',
    '300': 'briefcase-business',
    '400': 'gem',
    '500': 'lamp-floor',
    '600': 'book-open',
    '700': 'radio',
    '800': 'trophy',
    '900': 'toy-brick'
};
document.querySelectorAll('select[name="category"]').forEach((categorySelect) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'category-select-wrap';
    wrapper.appendChild(document.createElement('i'));
    categorySelect.parentNode.insertBefore(wrapper, categorySelect);
    wrapper.appendChild(categorySelect);
    const updateCategoryIcon = () => {
        const iconName = categoryIcons[categorySelect.value] || 'layers';
        const visibleIcon = wrapper.querySelector('svg, i');
        const replacement = document.createElement('i');
        replacement.setAttribute('data-lucide', iconName);
        if (visibleIcon) visibleIcon.replaceWith(replacement);
        else wrapper.prepend(replacement);
    };
    categorySelect.addEventListener('change', updateCategoryIcon);
    updateCategoryIcon();
    if (window.lucide) window.lucide.createIcons();
});

document.querySelectorAll('.status-badge').forEach((badge) => {
    const row = badge.closest('tr');
    const editLink = row ? row.querySelector('a[href*="action=edit"]') : null;
    const match = editLink ? editLink.href.match(/[?&]id=(\d+)/) : null;
    const productId = match ? match[1] : null;
    if (!productId) return;
    let current = badge.textContent.trim();
    const wrapper = document.createElement('span');
    wrapper.className = 'status-control';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = `status-badge status-editor ${badge.className.replace('status-badge', '').trim()}`;
    trigger.innerHTML = `<span>${current}</span><i data-lucide="chevron-down"></i>`;
    const menu = document.createElement('div');
    menu.className = 'status-menu';
    ['Disponível', 'Vendido', 'Reservado'].forEach((status) => {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = `status-option ${status === current ? 'selected' : ''}`;
        option.dataset.status = status;
        option.innerHTML = `<span class="status-dot"></span>${status}`;
        option.addEventListener('click', async() => updateStatus(status));
        menu.append(option);
    });
    wrapper.append(trigger, menu);
    trigger.addEventListener('click', () => wrapper.classList.toggle('open'));
    const updateStatus = async(status) => {
        const previous = current;
        const response = await fetch('status_update.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csrf: document.querySelector('meta[name="csrf-token"]').content, id: productId, status }) });
        if (!response.ok) {
            window.alert('Não foi possível atualizar o status.');
            return;
        }
        current = status;
        trigger.querySelector('span').textContent = status;
        trigger.className = `status-badge status-editor ${response.headers.get('X-Status-Class') || ''}`;
        wrapper.classList.remove('open');
    };
    wrapper.append(menu);
    badge.replaceWith(wrapper);
    if (window.lucide) window.lucide.createIcons();
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('.status-control.open').forEach((control) => {
        if (!control.contains(event.target)) control.classList.remove('open');
    });
});