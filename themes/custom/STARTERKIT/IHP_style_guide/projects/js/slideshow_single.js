document.querySelectorAll(".slider").forEach((slider) => {
    let index = 0;
    const slides = slider.querySelectorAll(".slide");
    const totalSlides = slides.length;
    const prevBtn = slider.querySelector(".prev");
    const nextBtn = slider.querySelector(".next");

    function changeSlide(direction) {
        index = (index + direction + totalSlides) % totalSlides;
        slider.querySelector(".slides").style.transform = `translateX(-${index * 100}%)`;
    }

    prevBtn.addEventListener("click", () => changeSlide(-1));
    nextBtn.addEventListener("click", () => changeSlide(1));

    // Auto slide every 3 seconds
    setInterval(() => changeSlide(1), 3000);
});

