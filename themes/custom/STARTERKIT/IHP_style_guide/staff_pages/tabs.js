document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', function() {
        // Remove 'active' from all tabs
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        // Remove 'active' from all content sections
        document.querySelectorAll('.content').forEach(c => c.classList.remove('active'));

        // Add 'active' to clicked tab
        this.classList.add('active');
        // Show corresponding content
        document.getElementById(this.getAttribute('data-tab')).classList.add('active');
    });
});