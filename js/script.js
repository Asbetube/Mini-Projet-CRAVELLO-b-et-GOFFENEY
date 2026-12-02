document.addEventListener('DOMContentLoaded', () => {
    const slides      = document.querySelectorAll('#citation-carousel .slide');
    const dots        = document.querySelectorAll('#carousel-dots .dot');
    const btnPrev     = document.getElementById('btn-prev');
    const btnNext     = document.getElementById('btn-next');
    const progressBar = document.getElementById('progress-bar');

    if (slides.length <= 1) {
        return;
    }

    const DUREE_MS = 15000; // Défilement automatique toutes les 15 secondes
    let indexActuel = 0;
    let minuteur    = null;

    function animerBarreProgression() {
        if (!progressBar) return;
        progressBar.style.transition = 'none';
        progressBar.style.width = '0%';
        void progressBar.offsetWidth;
        progressBar.style.transition = `width ${DUREE_MS}ms linear`;
        progressBar.style.width = '100%';
    }

    function afficherSlide(nouvelIndex) {
        const total = slides.length;
        indexActuel = ((nouvelIndex % total) + total) % total;

        slides.forEach((slide, i) => {
            const estActif = (i === indexActuel);
            slide.classList.toggle('active', estActif);
            slide.setAttribute('aria-hidden', estActif ? 'false' : 'true');
        });

        dots.forEach((dot, i) => {
            dot.classList.toggle('active', i === indexActuel);
        });

        relancerMinuteur();
    }

    function relancerMinuteur() {
        clearInterval(minuteur);
        animerBarreProgression();
        minuteur = setInterval(() => {
            afficherSlide(indexActuel + 1);
        }, DUREE_MS);
    }

    btnNext?.addEventListener('click', () => afficherSlide(indexActuel + 1));
    btnPrev?.addEventListener('click', () => afficherSlide(indexActuel - 1));

    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            const cible = Number.parseInt(dot.dataset.index, 10);
            if (!Number.isNaN(cible)) {
                afficherSlide(cible);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') afficherSlide(indexActuel + 1);
        if (event.key === 'ArrowLeft')  afficherSlide(indexActuel - 1);
    });

    relancerMinuteur();
});