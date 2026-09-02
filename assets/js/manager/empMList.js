const processUrl = "/dpz-eims/process/manager/empMlistProcess.php";

const employeeSearch = document.getElementById("employeeSearch");
const employeeRows = document.querySelectorAll(".emp-list tbody tr");

employeeSearch.addEventListener("input", function () {
    const search = this.value.toLowerCase();

    employeeRows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(search) ? "" : "none";
    });
});


const addModal = document.getElementById("addEmployeeModal");
const addEmployeeForm = document.getElementById("addEmployeeForm");
const addProfile = document.getElementById("addProfile");
const addProfilePreview = document.getElementById("addProfilePreview");

document.getElementById("openAddEmployee").addEventListener("click", () => {
    addModal.classList.add("show");
});

function closeAddModal() {
    addModal.classList.remove("show");
}

document.getElementById("closeAddEmployee").addEventListener("click", closeAddModal);
document.getElementById("cancelAddEmployee").addEventListener("click", closeAddModal);

document.querySelector(".add-modal-overlay").addEventListener("click", closeAddModal);

addProfile.addEventListener("change", function () {
    if (this.files[0]) {
        addProfilePreview.src = URL.createObjectURL(this.files[0]);
    }
});


addEmployeeForm.addEventListener("submit", function (event) {
    event.preventDefault();

    fetch(processUrl, {
        method: "POST",
        body: new FormData(addEmployeeForm)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            closeAddModal();
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error(error);
        alert("Something went wrong while adding the employee.");
    });
});


const addPassword = document.getElementById("addPassword");
const showAddPassword = document.getElementById("showAddPassword");

showAddPassword.addEventListener("click", function () {
    const show = addPassword.type === "password";

    addPassword.type = show ? "text" : "password";
    this.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
});


const viewModal = document.getElementById("viewModal");

function loadEmployee(employeeId, callback) {
    fetch(processUrl + "?employee_id=" + encodeURIComponent(employeeId))
        .then(response => {
            if (!response.ok) {
                throw new Error("Failed to load employee.");
            }

            return response.json();
        })
        .then(employee => callback(employee))
        .catch(error => {
            console.error(error);
            alert("Failed to load employee information.");
        });
}


document.querySelectorAll(".action-view").forEach(button => {

    button.addEventListener("click", function () {

        loadEmployee(this.dataset.employeeId, employee => {

            document.getElementById("modalProfile").src =
                "/dpz-eims/uploads/profile/" + (employee.profile_picture || "default-picture.jpg");

            document.getElementById("modalName").textContent = employee.employee_name;
            document.getElementById("modalRole").textContent = employee.role;
            document.getElementById("modalEmployeeId").textContent = employee.employee_id;

            document.getElementById("detailEmployeeId").textContent = employee.employee_id;
            document.getElementById("detailName").textContent = employee.employee_name;
            document.getElementById("detailRole").textContent = employee.role;
            document.getElementById("detailDepartment").textContent = employee.department || "";
            document.getElementById("detailEmail").textContent = employee.email;
            document.getElementById("detailStatus").textContent = employee.status;
            document.getElementById("detailHireDate").textContent = employee.hire_date;

            viewModal.classList.add("show");

        });

    });

});


function closeViewModal() {
    viewModal.classList.remove("show");
}

document.getElementById("closeViewModal").addEventListener("click", closeViewModal);
document.querySelector(".view-modal-overlay").addEventListener("click", closeViewModal);


const editModal = document.getElementById("editModal");
const editEmployeeForm = document.getElementById("editEmployeeForm");
const editProfile = document.getElementById("editProfile");
const editProfilePreview = document.getElementById("editProfilePreview");

document.querySelectorAll(".action-edit").forEach(button => {

    button.addEventListener("click", function () {

        loadEmployee(this.dataset.employeeId, employee => {

            document.getElementById("editOriginalEmployeeId").value = employee.employee_id;
            document.getElementById("editEmployeeId").value = employee.employee_id;
            document.getElementById("editName").value = employee.employee_name;
            document.getElementById("editRole").value = employee.role;
            document.getElementById("editDepartment").value = employee.department_id;
            document.getElementById("editEmail").value = employee.email;
            document.getElementById("editStatus").value = employee.status;
            document.getElementById("editHireDate").value = employee.hire_date;

            editProfilePreview.src =
                "/dpz-eims/uploads/profile/" + (employee.profile_picture || "default-picture.jpg");

            document.getElementById("editPassword").value = "";

            editModal.classList.add("show");

        });

    });

});


editProfile.addEventListener("change", function () {
    if (this.files[0]) {
        editProfilePreview.src = URL.createObjectURL(this.files[0]);
    }
});


function closeEditModal() {
    editModal.classList.remove("show");
}

document.getElementById("closeEditModal").addEventListener("click", closeEditModal);
document.getElementById("cancelEdit").addEventListener("click", closeEditModal);
document.querySelector(".edit-modal-overlay").addEventListener("click", closeEditModal);


editEmployeeForm.addEventListener("submit", function (event) {
    event.preventDefault();

    fetch(processUrl, {
        method: "POST",
        body: new FormData(editEmployeeForm)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            closeEditModal();
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error(error);
        alert("Something went wrong while updating the employee.");
    });
});


const editPassword = document.getElementById("editPassword");
const showEditPassword = document.getElementById("showEditPassword");

showEditPassword.addEventListener("click", function () {
    const show = editPassword.type === "password";

    editPassword.type = show ? "text" : "password";
    this.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
});


const deleteModal = document.getElementById("deleteModal");
const deleteEmployeeId = document.getElementById("deleteEmployeeId");
const deleteEmployeeName = document.getElementById("deleteEmployeeName");

document.querySelectorAll(".action-delete").forEach(button => {

    button.addEventListener("click", function () {

        deleteEmployeeId.value = this.dataset.employeeId;
        deleteEmployeeName.textContent = this.dataset.name;

        deleteModal.classList.add("show");

    });

});


function closeDeleteModal() {
    deleteModal.classList.remove("show");
}

document.getElementById("closeDeleteModal").addEventListener("click", closeDeleteModal);
document.getElementById("cancelDelete").addEventListener("click", closeDeleteModal);
document.querySelector(".delete-modal-overlay").addEventListener("click", closeDeleteModal);


document.getElementById("confirmDelete").addEventListener("click", function () {

    const formData = new FormData();

    formData.append("action", "delete");
    formData.append("employee_id", deleteEmployeeId.value);

    fetch(processUrl, {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            closeDeleteModal();
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error(error);
        alert("Something went wrong while deleting the employee.");
    });

});


document.addEventListener("keydown", function (event) {

    if (event.key !== "Escape") {
        return;
    }

    closeAddModal();
    closeViewModal();
    closeEditModal();
    closeDeleteModal();

});