const search = document.getElementById("attendanceSearch");
const rows = document.querySelectorAll(".attendance-list tbody tr");

search.addEventListener("input", function () {

    const value = this.value.toLowerCase().trim();

    rows.forEach(row => {

        const employee = row.textContent.toLowerCase();

        row.style.display = employee.includes(value) ? "" : "none";

    });

});