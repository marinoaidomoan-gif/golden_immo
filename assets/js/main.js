// FAQ — Ouvrir/Fermer une question
function toggleFaq(bouton) {
    var reponse = bouton.nextElementSibling;
    var estOuvert = bouton.classList.contains('ouvert');

    document.querySelectorAll('.faq-question').forEach(function(q) {
        q.classList.remove('ouvert');
        q.nextElementSibling.classList.remove('visible');
    });

    if(!estOuvert){
        bouton.classList.add('ouvert');
        reponse.classList.add('visible');
    }
}

// BIENS — Filtrer par type (tous, location, vente)
function filtrerBiens(type, element) {
    // ← on ajoute "element" en paramètre
    document.querySelectorAll('.filtre-btn').forEach(function(btn) {
        btn.classList.remove('actif');
    });
    element.classList.add('actif'); // ← on utilise element au lieu de event.target

    document.querySelectorAll('.bien-carte').forEach(function(carte) {
        if(type === 'tous' || carte.dataset.type === type){
            carte.style.display = 'block';
        }else{
            carte.style.display = 'none';
        }
    });
}

// Afficher/Cacher le mot de passe
function togglePwd(inputId, bouton) {
    var input = document.getElementById(inputId);
    var icone = bouton.querySelector('i');

    if(input.type === 'password'){
        input.type  = 'text';
        icone.className = 'fa-solid fa-eye-slash';
    }else{
        input.type  = 'password';
        icone.className = 'fa-solid fa-eye';
    }
}