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
            throw new Error(
                "Server error " + response.status + ": " + text
            );
        }

        let data;

        try {
            data = JSON.parse(text);
        } catch (error) {
            console.error("Invalid JSON returned by PHP:", text);

            throw new Error(
                "Invalid server response. Check the browser console."
            );
        }

        return data;
    });
}


function markDone(button) {

    const box = button.closest(".attendance-box");

    if (box) {
        box.classList.add("is-done");
    }
}


function formatTime(time) {

    if (!time) {
        return "---";
    }

    const parts = time.split(":");

    if (parts.length < 2) {
        return time;
    }

    let hour = parseInt(parts[0], 10);
    const minute = parts[1];

    const period = hour >= 12 ? "PM" : "AM";

    hour = hour % 12;

    if (hour === 0) {
        hour = 12;
    }

    return hour + ":" + minute + " " + period;
}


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

            markDone(timeInBtn);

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

            console.error("Time In Error:", error);

            timeInBtn.disabled = false;

            alert(
                "Something went wrong while timing in."
            );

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

            markDone(breakInBtn);

            breakOutBtn.disabled = false;

            timeOutBtn.disabled = true;

        })

        .catch(error => {

            console.error("Break In Error:", error);

            breakInBtn.disabled = false;

            alert(
                "Something went wrong while starting the break."
            );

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

            markDone(breakOutBtn);

            timeOutBtn.disabled = false;

        })

        .catch(error => {

            console.error("Break Out Error:", error);

            breakOutBtn.disabled = false;

            alert(
                "Something went wrong while ending the break."
            );

        });

});


timeOutBtn.addEventListener("click", function () {

    timeOutBtn.disabled = true;

    sendAttendance("time_out")

        .then(data => {

            console.log("Time Out Data:", data);

            if (!data.success) {

                alert(data.message);

                timeOutBtn.disabled = false;

                return;
            }

            timeOutDisplay.textContent = data.time_out;

            timeOutBtn.textContent = "TIMED OUT";

            markDone(timeOutBtn);

            breakInBtn.disabled = true;

            breakOutBtn.disabled = true;

            timeOutBtn.disabled = true;


            const noRecords = table.querySelector(".no-records");

            if (noRecords) {
                noRecords.closest("tr").remove();
            }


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

                <td>
                    ${new Date(
                        data.date + " 00:00:00"
                    ).toLocaleDateString("en-US", {
                        weekday: "long"
                    })}
                </td>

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

    console.error("Time Out Error:", error);

    timeOutBtn.disabled = false;

    alert(error.message);

});

});


function updateAttendanceButtons() {

    if (!todayAttendance) {
        return;
    }


    if (todayAttendance.timeIn) {

        timeInBtn.disabled = true;

        timeInBtn.textContent = "TIMED IN";

        timeInDisplay.textContent =
            formatTime(todayAttendance.timeIn);

        markDone(timeInBtn);

        breakInBtn.disabled = false;
    }


    if (todayAttendance.breakIn) {

        breakInBtn.disabled = true;

        breakInBtn.textContent = "ON BREAK";

        breakOutBtn.disabled = false;

        timeOutBtn.disabled = true;

        breakInDisplay.textContent =
            formatTime(todayAttendance.breakIn);

        markDone(breakInBtn);
    }


    if (todayAttendance.breakOut) {

        breakOutBtn.disabled = true;

        breakOutBtn.textContent = "BREAK ENDED";

        timeOutBtn.disabled = false;

        breakOutDisplay.textContent =
            formatTime(todayAttendance.breakOut);

        markDone(breakOutBtn);
    }


    if (todayAttendance.timeOut) {

        timeOutBtn.disabled = true;

        timeOutBtn.textContent = "TIMED OUT";

        breakInBtn.disabled = true;

        breakOutBtn.disabled = true;

        timeOutDisplay.textContent =
            formatTime(todayAttendance.timeOut);

        markDone(timeOutBtn);
    }
}




updateDateTime();

setInterval(updateDateTime, 1000);

updateAttendanceButtons();