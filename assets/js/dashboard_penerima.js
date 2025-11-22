// Dashboard Penerima JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Auto-update time
    function updateTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        const timeString = now.toLocaleDateString('id-ID', options);
        
        const timeElement = document.getElementById('current-time');
        if (timeElement) {
            timeElement.textContent = timeString;
        }
    }
    
    // Update time immediately and every minute
    updateTime();
    setInterval(updateTime, 60000);
    
    // Card hover effects
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Table row click effects
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('click', function() {
            this.style.backgroundColor = '#f8f9fa';
            setTimeout(() => {
                this.style.backgroundColor = '';
            }, 200);
        });
    });
    
    // Smooth scrolling for sidebar links
    document.querySelectorAll('.side-list a').forEach(link => {
        link.addEventListener('click', function(e) {
            if (this.getAttribute('href').startsWith('#')) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });
    
    // Add current time element if not exists
    if (!document.getElementById('current-time')) {
        const timeElement = document.createElement('div');
        timeElement.id = 'current-time';
        timeElement.className = 'last-updated';
        timeElement.style.marginTop = '1rem';
        timeElement.style.textAlign = 'right';
        timeElement.style.color = '#6c757d';
        timeElement.style.fontSize = '0.85rem';
        timeElement.style.fontStyle = 'italic';
        
        const panel = document.querySelector('.panel');
        if (panel) {
            panel.appendChild(timeElement);
        }
        
        updateTime();
    }
    
    console.log('Dashboard Penerima loaded successfully');
});