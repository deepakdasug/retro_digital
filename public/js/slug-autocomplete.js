document.querySelectorAll('[data-slug-autocomplete]').forEach((root) => {
    const input = document.getElementById(root.dataset.input);
    const list = root.querySelector('[role="listbox"]');
    let activeIndex = -1;
    let timer;
    let controller;
    let requestVersion = 0;

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');

    const close = () => {
        clearTimeout(timer);
        controller?.abort();
        requestVersion += 1;
        list.hidden = true;
        activeIndex = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    };

    const activate = (index) => {
        activeIndex = index;
        Array.from(list.children).forEach((option, optionIndex) => {
            option.setAttribute('aria-selected', String(optionIndex === index));
        });
        const option = list.children[index];
        input.setAttribute('aria-activedescendant', option.id);
        option.scrollIntoView({ block: 'nearest' });
    };

    const select = (slug) => {
        input.value = slug;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        close();
    };

    input.addEventListener('input', (event) => {
        close();
        list.replaceChildren();
        const query = input.value.trim().toLowerCase();
        if (Array.from(query).length < 2 || event.isComposing) return;

        const version = requestVersion;
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const url = new URL(root.dataset.searchUrl, window.location.href);
                url.searchParams.set('q', query);
                const response = await fetch(url, {
                    signal: controller.signal,
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!response.ok) return;
                const slugs = await response.json();
                if (version !== requestVersion || document.activeElement !== input || !Array.isArray(slugs)) return;
                render(slugs);
            } catch (error) {
                // Leave the field editable when the request fails or is cancelled.
                if (error.name !== 'AbortError' && version === requestVersion) close();
            }
        }, 300);
    });

    const render = (slugs) => {
        list.replaceChildren();
        slugs.forEach((slug, index) => {
            const option = document.createElement('div');
            option.id = `${list.id}-${index}`;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.textContent = slug;
            option.addEventListener('mousedown', (event) => event.preventDefault());
            option.addEventListener('mouseenter', () => activate(index));
            option.addEventListener('click', () => select(slug));
            list.appendChild(option);
        });

        list.hidden = list.children.length === 0;
        input.setAttribute('aria-expanded', String(!list.hidden));
    };

    input.addEventListener('keydown', (event) => {
        if (list.hidden || event.isComposing) return;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const count = list.children.length;
            const next = activeIndex < 0
                ? (event.key === 'ArrowDown' ? 0 : count - 1)
                : (activeIndex + (event.key === 'ArrowDown' ? 1 : -1) + count) % count;
            activate(next);
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            select(list.children[activeIndex].textContent);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close();
        }
    });

    input.addEventListener('blur', close);
});
