const cards = [...document.querySelectorAll(".quote-card")];
const progressBar = document.getElementById("progressBar");
const counter = document.getElementById("counter");

let currentIndex = 0;
let quoteTimer = null;

const pad = (value) => String(value).padStart(2, "0");

function showQuote(index) {
    if (cards.length === 0) {
        return;
    }

    currentIndex = (index + cards.length) % cards.length;

    cards.forEach((card, cardIndex) => {
        card.classList.toggle("active", cardIndex === currentIndex);
    });

    if (counter) {
        counter.textContent =
            pad(currentIndex + 1) + " / " + pad(cards.length);
    }

    if (progressBar) {
        progressBar.style.transition = "none";
        progressBar.style.width = "0%";

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                progressBar.style.transition = "width 15s linear";
                progressBar.style.width = "100%";
            });
        });
    }
}

function restartQuoteTimer() {
    showQuote(currentIndex);
    window.clearInterval(quoteTimer);

    if (cards.length > 1) {
        quoteTimer = window.setInterval(() => {
            showQuote(currentIndex + 1);
        }, 15000);
    }
}

document.getElementById("prev")?.addEventListener("click", () => {
    showQuote(currentIndex - 1);
    restartQuoteTimer();
});

document.getElementById("next")?.addEventListener("click", () => {
    showQuote(currentIndex + 1);
    restartQuoteTimer();
});

restartQuoteTimer();

// L’image change selon son propre cycle, indépendamment des citations.
const imageIds = [
    "photo-1500530855697-b586d89ba3ee",
    "photo-1470770841072-f978cf4d019e",
    "photo-1500534623283-312aade485b7",
    "photo-1470252649378-9c29740c9fa8",
];

const hero = document.getElementById("heroImage");
let imageIndex = Math.floor(Math.random() * imageIds.length);

function changeHeroImage() {
    if (!hero) {
        return;
    }

    const imageId = imageIds[imageIndex % imageIds.length];
    imageIndex += 1;

    const image = new Image();

    image.onload = () => {
        hero.style.backgroundImage =
            'linear-gradient(180deg, transparent 65%, rgba(28, 38, 31, .18)), url("' +
            image.src +
            '")';
        hero.classList.add("loaded");
    };

    image.src =
        "https://images.unsplash.com/" +
        imageId +
        "?auto=format&fit=crop&w=1400&q=85";
}

changeHeroImage();
window.setInterval(changeHeroImage, 15000);