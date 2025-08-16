
function toggleAddForm() {
    document.getElementById('add-form').classList.toggle('active');
}

function toggleEditForm(IM) {
    const form = document.getElementById('edit-form-' + IM);
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}


document.getElementById('Contact').addEventListener('input', function (e) {
let value = e.target.value.replace(/\D/g, ''); // Supprime les caractères non numériques
let formattedValue = '';

if (value.length > 0) formattedValue += value.substring(0, 3);  
if (value.length > 3) formattedValue += ' ' + value.substring(3, 5);  
if (value.length > 5) formattedValue += ' ' + value.substring(5, 8);  
if (value.length > 8) formattedValue += ' ' + value.substring(8, 10);  

e.target.value = formattedValue;
});


function toggleConjointFields() {
const situation = document.getElementById('situation').value;
const nomConjoint = document.getElementById('NomConjoint');
const prenomConjoint = document.getElementById('PrenomConjoint');

if (situation === 'Marie(e)') {
    nomConjoint.required = true;
    prenomConjoint.required = false; // On rend le prénom non obligatoire
    nomConjoint.closest('.form-group').style.display = 'block';
    prenomConjoint.closest('.form-group').style.display = 'block';
} else {
    nomConjoint.required = false;
    prenomConjoint.required = false;
    nomConjoint.closest('.form-group').style.display = 'none';
    prenomConjoint.closest('.form-group').style.display = 'none';
}
}

// Appliquer la fonction au chargement de la page et lors du changement de la situation
document.addEventListener('DOMContentLoaded', toggleConjointFields);
document.getElementById('situation').addEventListener('change', toggleConjointFields);


function formatContact(contact) {
// Supprime tous les espaces existants
contact = contact.replace(/\s/g, '');
// Ajoute des espaces pour le format 03X XX XXX XX
if (contact.length > 3) contact = contact.substring(0, 3) + ' ' + contact.substring(3);
if (contact.length > 6) contact = contact.substring(0, 6) + ' ' + contact.substring(6);
if (contact.length > 10) contact = contact.substring(0, 10) + ' ' + contact.substring(10);
return contact;
}

// Appliquer le formatage au chargement de la page
document.addEventListener('DOMContentLoaded', function () {
const contactInputs = document.querySelectorAll('input[name="Contact"]');
contactInputs.forEach(input => {
    input.value = formatContact(input.value);
});
});

document.querySelectorAll('form').forEach(form => {
form.addEventListener('submit', function (e) {
    const contactInput = form.querySelector('input[name="Contact"]');
    if (contactInput) {
        // Supprime les espaces avant la soumission
        contactInput.value = contactInput.value.replace(/\s/g, '');
    }
});
});



document.getElementById('datenais').addEventListener('change', function (e) {
const selectedDate = new Date(e.target.value);
const maxDate = new Date('1965-12-31');
const dateError = document.getElementById('dateError');

if (selectedDate > maxDate) {
    dateError.style.display = 'block';
    e.target.value = ''; // Réinitialiser la valeur
} else {
    dateError.style.display = 'none';
}
});


function toggleConjointFields(situationSelect) {
const formGroup = situationSelect.closest('.form-group').parentElement;
const nomConjoint = formGroup.querySelector('input[name="NomConjoint"]');
const prenomConjoint = formGroup.querySelector('input[name="PrenomConjoint"]');

if (situationSelect.value === 'Marie(e)') {
    nomConjoint.required = true;
    prenomConjoint.required = true;
    nomConjoint.closest('.form-group').style.display = 'block';
    prenomConjoint.closest('.form-group').style.display = 'block';
} else {
    nomConjoint.required = false;
    prenomConjoint.required = false;
    nomConjoint.closest('.form-group').style.display = 'none';
    prenomConjoint.closest('.form-group').style.display = 'none';
}
}

// Appliquer la fonction au chargement de la page
document.addEventListener('DOMContentLoaded', function () {
const situationSelects = document.querySelectorAll('select[name="situation"]');
situationSelects.forEach(select => {
    // Appliquer la fonction à chaque sélecteur de situation
    toggleConjointFields(select);

    // Ajouter un écouteur d'événement pour les changements
    select.addEventListener('change', function () {
        toggleConjointFields(select);
    });
});
});


   function toggleAddForm() {
    const form = document.getElementById('add-form');
    const overlay = document.querySelector('.azerty');

    if (form.classList.contains('active')) {
        form.classList.remove('active');
        overlay.classList.remove('active');
        setTimeout(() => { form.style.display = 'none'; }, 500); // Attendre la fin de l'animation
    } else {
        form.style.display = 'block';
        setTimeout(() => { form.classList.add('active'); }, 10); // Laisser le temps au DOM d'afficher
        overlay.classList.add('active');
    }
}

function toggleEditForm(numTarif) {
    const form = document.getElementById('edit-form-' + numTarif);
    const overlay = document.querySelector('.azerty');

    if (form.classList.contains('active')) {
        form.classList.remove('active');
        overlay.classList.remove('active');
        setTimeout(() => { form.style.display = 'none'; }, 500);
    } else {
        form.style.display = 'block';
        setTimeout(() => { form.classList.add('active'); }, 10);
        overlay.classList.add('active');
    }
}

