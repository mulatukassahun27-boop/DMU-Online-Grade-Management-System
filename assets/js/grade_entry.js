// Live grade entry calculation for Instructors
document.addEventListener("DOMContentLoaded", function () {
  const rows = document.querySelectorAll(".grade-row");

  rows.forEach((row) => {
    const quizInput = row.querySelector(".input-quiz");
    const midInput = row.querySelector(".input-mid");
    const labInput = row.querySelector(".input-lab");
    const finalInput = row.querySelector(".input-final");

    const totalCell = row.querySelector(".cell-total");
    const letterCell = row.querySelector(".cell-letter");
    const numGradeCell = row.querySelector(".cell-numgrade");
    const gpCell = row.querySelector(".cell-gp");
    const creditHours = parseFloat(row.dataset.credit || 3.0);

    function updateRowScore() {
      const q = parseFloat(quizInput.value) || 0;
      const m = parseFloat(midInput.value) || 0;
      const l = parseFloat(labInput.value) || 0;
      const f = parseFloat(finalInput.value) || 0;

      const total = Math.min(100, Math.max(0, q + m + l + f));
      let letter = "F";
      let numGrade = 0.0;

      if (total >= 90) { letter = "A+"; numGrade = 4.0; }
      else if (total >= 85) { letter = "A"; numGrade = 4.0; }
      else if (total >= 80) { letter = "A-"; numGrade = 3.75; }
      else if (total >= 75) { letter = "B+"; numGrade = 3.5; }
      else if (total >= 70) { letter = "B"; numGrade = 3.0; }
      else if (total >= 65) { letter = "B-"; numGrade = 2.75; }
      else if (total >= 60) { letter = "C+"; numGrade = 2.5; }
      else if (total >= 50) { letter = "C"; numGrade = 2.0; }
      else if (total >= 45) { letter = "C-"; numGrade = 1.5; }
      else if (total >= 40) { letter = "D"; numGrade = 1.0; }
      else { letter = "F"; numGrade = 0.0; }

      const gp = (creditHours * numGrade).toFixed(2);

      if (totalCell) totalCell.textContent = total.toFixed(2);
      if (letterCell) letterCell.textContent = letter;
      if (numGradeCell) numGradeCell.textContent = numGrade.toFixed(2);
      if (gpCell) gpCell.textContent = gp;
    }

    [quizInput, midInput, labInput, finalInput].forEach((inp) => {
      if (inp) {
        inp.addEventListener("input", updateRowScore);
      }
    });
  });
});
