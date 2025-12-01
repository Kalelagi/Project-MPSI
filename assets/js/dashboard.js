// Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    
    // Notification button click
    const notificationBtn = document.querySelector('.notification-btn');
    if (notificationBtn) {
        notificationBtn.addEventListener('click', function() {
            alert('Fitur notifikasi akan segera hadir!');
        });
    }
    
    // Menu button click
    const menuBtn = document.querySelector('.menu-btn');
    if (menuBtn) {
        menuBtn.addEventListener('click', function() {
            alert('Menu tambahan akan segera hadir!');
        });
    }
    
    // Animate booking cards on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    const bookingCards = document.querySelectorAll('.booking-card');
    bookingCards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'all 0.5s ease';
        observer.observe(card);
    });
    
    // Tips rotation (optional - untuk mengganti tips secara acak)
    const healthTips = [
        'Jangan lupa untuk minum air putih minimal 8 gelas sehari untuk menjaga kesehatan tubuh Anda.',
        'Tidur yang cukup (7-8 jam per hari) penting untuk kesehatan mental dan fisik.',
        'Olahraga ringan minimal 30 menit setiap hari dapat meningkatkan kesehatan jantung.',
        'Konsumsi buah dan sayuran segar setiap hari untuk memenuhi kebutuhan vitamin.',
        'Cuci tangan dengan sabun secara teratur untuk mencegah penyebaran penyakit.'
    ];
    
    const tipText = document.querySelector('.tip-text');
    if (tipText) {
        const randomTip = healthTips[Math.floor(Math.random() * healthTips.length)];
        tipText.textContent = randomTip;
    }
    
});