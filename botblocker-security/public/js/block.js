(function () {
  var data = window.bbcsBlockData;
  var target = document.getElementById("bbcs-block-status");

  if (!data || !target) {
    return;
  }

  target.textContent = "";

  if (data.isPermanent || data.waitSeconds > 0) {
    var heading = document.createElement("h1");
    heading.className = "info info-block";
    heading.textContent = data.accessBlocked;
    target.appendChild(heading);

    var message = document.createElement("h5");
    message.className = "block-string";
    message.dir = "auto";
    target.appendChild(message);

    if (data.isPermanent) {
      message.textContent = data.permanentMessage;
    } else {
      startCountdown(message, data);
    }
  }

  if (data.reasonView && data.reasonText) {
    target.appendChild(document.createElement("br"));
    target.appendChild(document.createTextNode(data.reasonText));
  }

  function startCountdown(message, data) {
    var day = 86400;
    var week = 7 * day;
    var endTime = Date.now() + data.waitSeconds * 1000;
    var timer;

    function pad(value) {
      return ("0" + value).slice(-2);
    }

    function updateCounter() {
      var timeLeft = Math.max(0, Math.ceil((endTime - Date.now()) / 1000));

      if (timeLeft >= week) {
        var weeks = Math.ceil(timeLeft / week);
        message.textContent = (weeks === 1 ? data.unlockWeek : data.unlockWeeks).replace("%d", weeks);
        var nextWeekChange = Math.max(week - 1, (weeks - 1) * week);
        setTimeout(updateCounter, (timeLeft - nextWeekChange) * 1000);
        return;
      }

      if (timeLeft > day) {
        var days = Math.ceil(timeLeft / day);
        message.textContent = (days === 1 ? data.unlockDay : data.unlockDays).replace("%d", days);
        setTimeout(updateCounter, (timeLeft - (days - 1) * day) * 1000);
        return;
      }

      if (!timer) {
        var parts = data.unlockMessage.split("%s");
        timer = document.createElement("bdi");
        timer.id = "countdownTimer";
        timer.dir = "ltr";
        message.textContent = parts[0];
        message.appendChild(timer);
        message.appendChild(document.createTextNode(parts[1] || ""));
      }

      var hours = Math.floor(timeLeft / 3600);
      var minutes = Math.floor(timeLeft / 60) % 60;
      var seconds = timeLeft % 60;
      timer.textContent = (hours > 0 ? pad(hours) + ":" : "") + pad(minutes) + ":" + pad(seconds);

      if (timeLeft <= 0) {
        location.reload();
        return;
      }

      setTimeout(updateCounter, 1000);
    }

    updateCounter();
  }
})();
