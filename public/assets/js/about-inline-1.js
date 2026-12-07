(function () {
    const tabs = document.querySelectorAll('.nav-tab');
    const sections = document.querySelectorAll('.content-section');
    if (!tabs.length || !sections.length) {
        return;
    }

    function activate(sectionId, updateHash) {
        tabs.forEach(tab => {
            const isActive = tab.dataset.section === sectionId;
            tab.classList.toggle('active', isActive);
            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        sections.forEach(section => {
            section.classList.toggle('active', section.id === sectionId);
        });

        if (updateHash) {
            history.replaceState(null, '', '#' + sectionId);
        }
    }

    tabs.forEach(tab => {
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-selected', tab.classList.contains('active') ? 'true' : 'false');
        tab.addEventListener('click', () => activate(tab.dataset.section, true));
    });

    const initial = location.hash.replace('#', '');
    if (initial === 'contact' || initial === 'about') {
        activate(initial, false);
    }

    window.addEventListener('hashchange', () => {
        const sectionId = location.hash.replace('#', '');
        if (sectionId) {
            activate(sectionId, false);
        }
    });
})();
