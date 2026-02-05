// -------------------- Onglets Dashboard --------------------
document.addEventListener("DOMContentLoaded", function(){
    const links = document.querySelectorAll('.sidebar-menu a[data-section]');
    const sections = document.querySelectorAll('.dashboard-section');

    links.forEach(link=>{
        link.addEventListener('click', function(e){
            e.preventDefault();

            // Activer lien
            links.forEach(l=>l.classList.remove('active'));
            this.classList.add('active');

            // Activer section
            const sectionId = 'section-' + this.getAttribute('data-section');
            sections.forEach(sec => sec.classList.remove('active'));
            document.getElementById(sectionId).classList.add('active');
        });
    });

    // -------------------- Formulaire Reset Password --------------------
    const form = document.getElementById('dashboard-email-form');
    if(form){
        form.addEventListener('submit', function(e){
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action','request_password_reset');

            const btn = this.querySelector('button');
            btn.disabled = true;

            fetch(ajaxurl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                const msg = document.getElementById('dashboard-message');
                msg.style.color = data.success ? 'lightgreen' : 'red';
                msg.textContent = data.data;
                btn.disabled = false;
            });
        });
    }
});