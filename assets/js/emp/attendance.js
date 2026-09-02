const timeInBtn = document.getElementById("timeInBtn");
const breakInBtn = document.getElementById("breakInBtn");
const breakOutBtn = document.getElementById("breakOutBtn");
const timeOutBtn = document.getElementById("timeOutBtn");

const timeInDisplay = document.getElementById("timeInDisplay");
const breakInDisplay = document.getElementById("breakInDisplay");
const breakOutDisplay = document.getElementById("breakOutDisplay");
const timeOutDisplay = document.getElementById("timeOutDisplay");

const currentDate = document.getElementById("currentDate");
const currentTime = document.getElementById("currentTime");

const table = document.getElementById("attendanceTableBody");


function sendAttendance(action) {

    return fetch("/dpz-eims/process/emp/attendanceProcess.php", {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
        },

        body: "action=" + encodeURIComponent(action)

    }).then(async response => {

        const text = await response.text();

        console.log("Attendance response:", text);

        if (!response.ok) {
            throw new Error("Server error: " + response.status);
        }

        try {

            return JSON.parse(text);

        } catch (error) {

            console.error("Invalid JSON:", text);

            throw new Error("Invalid server response.");
        }
    });
}


timeInBtn.addEventListener("click", function () {

    timeInBtn.disabled = true;

    sendAttendance("time_in")

        .then(data => {

            if (!data.success) {

                alert(data.message);

                timeInBtn.disabled = false;

                return;
            }


            timeInDisplay.textContent = data.time_in;

            timeInBtn.textContent = "TIMED IN";

            timeInBtn.disabled = true;

            breakInBtn.disabled = false;


            if (data.status === "Late") {

                alert(
                    "You are late by " +
                    data.late_minutes +
                    " minutes."
                );
            }

        })

        .catch(error => {

            console.error(error);

            timeInBtn.disabled = false;

            alert("Something went wrong while timing in.");

        });

});


breakInBtn.addEventListener("click", function () {

    breakInBtn.disabled = true;

    sendAttendance("break_in")

        .then(data => {

            if (!data.success) {

                alert(data.message);

                breakInBtn.disabled = false;

                return;
            }


            breakInDisplay.textContent = data.break_in;

            breakInBtn.textContent = "ON BREAK";

            breakInBtn.disabled = true;

            breakOutBtn.disabled = false;

            timeOutBtn.disabled = true;

        })

        .catch(error => {

            console.error(error);

            breakInBtn.disabled = false;

            alert("Something went wrong while starting the break.");

        });

});


breakOutBtn.addEventListener("click", function () {

    breakOutBtn.disabled = true;

    sendAttendance("break_out")

        .then(data => {

            if (!data.success) {

                alert(data.message);

                breakOutBtn.disabled = false;

                return;
            }


            breakOutDisplay.textContent = data.break_out;

            breakOutBtn.textContent = "BREAK ENDED";

            breakOutBtn.disabled = true;

            timeOutBtn.disabled = false;

        })

        .catch(error => {

            console.error(error);

            breakOutBtn.disabled = false;

            alert("Something went wrong while ending the break.");

        });

});


timeOutBtn.addEventListener("click", function () {

    timeOutBtn.disabled = true;

    sendAttendance("time_out")

        .then(data => {

            if (!data.success) {

                alert(data.message);

                timeOutBtn.disabled = false;

                return;
            }


            timeOutDisplay.textContent = data.time_out;

            timeOutBtn.textContent = "TIMED OUT";

            timeOutBtn.disabled = true;

            breakInBtn.disabled = true;

            breakOutBtn.disabled = true;


            const row = document.createElement("tr");


            let statusClass = "";

            if (data.status === "Present") {

                statusClass = "present";

            } else if (data.status === "Late") {

                statusClass = "late";

            } else if (data.status === "Absent") {

                statusClass = "absent";

            } else if (data.status === "Day Off") {

                statusClass = "day-off";
            }


            row.innerHTML = `
                <td>${data.date}</td>
                <td>${new Date(data.date).toLocaleDateString("en-US", {
                    weekday: "long"
                })}</td>
                <td>${data.time_in}</td>
                <td>${data.time_out}</td>
                <td>${data.break_hours}</td>
                <td>${data.total_hours}</td>
                <td>
                    <span class="status ${statusClass}">
                        ${data.status}
                    </span>
                </td>
            `;


            table.prepend(row);

        })

        .catch(error => {

            console.error(error);

            timeOutBtn.disabled = false;

            alert("Something went wrong while timing out.");

        });

});


function updateDateTime() {

    const now = new Date();


    currentDate.textContent = now.toLocaleDateString(
        "en-US",
        {
            timeZone: "Asia/Manila",
            weekday: "long",
            month: "long",
            day: "numeric",
            year: "numeric"
        }
    );


    currentTime.textContent = now.toLocaleTimeString(
        "en-US",
        {
            timeZone: "Asia/Manila",
            hour: "numeric",
            minute: "2-digit",
            second: "2-digit"
        }
    );
}


updateDateTime();

setInterval(updateDateTime, 1000);


function updateAttendanceButtons() {

    if (!todayAttendance) {
        return;
    }


    if (todayAttendance.timeIn) {

        timeInBtn.disabled = true;

        timeInBtn.textContent = "TIMED IN";


        timeInDisplay.textContent = new Date(
            "1970-01-01 " + todayAttendance.timeIn
        ).toLocaleTimeString(
            "en-US",
            {
                hour: "numeric",
                minute: "2-digit"
            }
        );


        breakInBtn.disabled = false;
    }


    if (todayAttendance.breakIn) {

        breakInBtn.disabled = true;

        breakInBtn.textContent = "ON BREAK";

        breakOutBtn.disabled = false;

        timeOutBtn.disabled = true;


        breakInDisplay.textContent = new Date(
            "1970-01-01 " + todayAttendance.breakIn
        ).toLocaleTimeString(
            "en-US",
            {
                hour: "numeric",
                minute: "2-digit"
            }
        );
    }


    if (todayAttendance.breakOut) {

        breakOutBtn.disabled = true;

        breakOutBtn.textContent = "BREAK ENDED";

        timeOutBtn.disabled = false;


        breakOutDisplay.textContent = new Date(
            "1970-01-01 " + todayAttendance.breakOut
        ).toLocaleTimeString(
            "en-US",
            {
                hour: "numeric",
                minute: "2-digit"
            }
        );
    }


    if (todayAttendance.timeOut) {

        timeOutBtn.disabled = true;

        timeOutBtn.textContent = "TIMED OUT";

        breakInBtn.disabled = true;

        breakOutBtn.disabled = true;


        timeOutDisplay.textContent = new Date(
            "1970-01-01 " + todayAttendance.timeOut
        ).toLocaleTimeString(
            "en-US",
            {
                hour: "numeric",
                minute: "2-digit"
            }
        );
    }
}


updateAttendanceButtons();