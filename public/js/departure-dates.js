for (const start of document.querySelectorAll('input[name="departure_from"]')) {
    const end = start.form.elements.departure_to;
    const today = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Asia/Tomsk',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());

    function updateLimits() {
        start.min = today;
        end.min = start.value && start.value > today ? start.value : today;
    }

    start.addEventListener('input', updateLimits);
    updateLimits();
}
