function openEditModal(id, name, email, phone, age, gender, diagnosis) {
    document.getElementById('edit_id').value        = id;
    document.getElementById('edit_name').value      = name;
    document.getElementById('edit_email').value     = email;
    document.getElementById('edit_phone').value     = phone;
    document.getElementById('edit_age').value       = age;
    document.getElementById('edit_gender').value    = gender;
    document.getElementById('edit_diagnosis').value = diagnosis;
    new bootstrap.Modal(document.getElementById('editPatientModal')).show();
}

function openDeleteModal(id, name) {
    document.getElementById('delete_id').value  = id;
    document.getElementById('delete_name').innerHTML = name;
    new bootstrap.Modal(document.getElementById('deletePatientModal')).show();
}

if (window.location.search.includes('msg=')) {
    const url = new URL(window.location.href);
    url.searchParams.delete('msg');
    window.history.replaceState({}, '', url);
}