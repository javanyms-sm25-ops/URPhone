'use strict';

document.querySelector('.print-invoice-btn')?.addEventListener('click', () => window.print());
document.addEventListener('submit', event => {
    const prompt = event.submitter?.dataset.confirm;
    if (prompt && !window.confirm(prompt)) event.preventDefault();
});
document.querySelectorAll('.cart-qty-input').forEach(input => {
    input.addEventListener('change', () => {
        if (input.checkValidity()) input.form.requestSubmit();
    });
});

const slides = document.querySelectorAll('.slider-image');
const dots = document.querySelectorAll('.slider-dots .dot');
if (slides.length > 1) {
    let active = 0;
    const showSlide = index => {
        active = (index + slides.length) % slides.length;
        document.querySelector('#slider-track').style.transform = 'translateX(-' + active * 100 + '%)';
        dots.forEach((dot, i) => dot.classList.toggle('active', i === active));
    };
    document.querySelector('.slider-prev').addEventListener('click', () => showSlide(active - 1));
    document.querySelector('.slider-next').addEventListener('click', () => showSlide(active + 1));
    dots.forEach((dot, index) => dot.addEventListener('click', () => showSlide(index)));
} else {
    document.querySelectorAll('.slider-arrow').forEach(button => button.remove());
}

document.querySelector('#add-image-btn')?.addEventListener('click', () => {
    const slots = document.querySelector('#photo-slots');
    const newSlot = slots.firstElementChild.cloneNode(true);
    newSlot.querySelector('img')?.remove();
    newSlot.querySelectorAll('input').forEach(input => {
        input.name = input.name.replace(/\[\d+\]/, '[' + slots.children.length + ']');
        input.value = '';
        input.checked = false;
    });
    slots.append(newSlot);
    newSlot.querySelector('input').focus();
});

function renderReports() {
    document.querySelectorAll('canvas[data-chart]').forEach(canvas => {
        const section = canvas.closest('section');
        const rows = [...section.querySelectorAll('.report-bar')];
        canvas.parentElement.hidden = false;
        new Chart(canvas, {
            type: canvas.dataset.chart,
            data: {
                labels: rows.map(row => row.dataset.label),
                datasets: [{
                    label: section.querySelector('h2').textContent,
                    data: rows.map(row => Number(row.dataset.value)),
                    backgroundColor: ['#ed4d2d','#269487','#edab35','#5275ba','#be6899','#798349'],
                    borderColor: canvas.dataset.chart === 'line' ? '#ed4d2d' : '#fff'
                }]
            },
            options: { maintainAspectRatio: false, plugins: { legend: {display: canvas.dataset.chart === 'pie'} } }
        });
        section.querySelector('details').open = false;
    });
}
if (window.Chart) renderReports();
else document.querySelector('#chart-lib')?.addEventListener('load', renderReports);
