const fadeInElements = document.querySelectorAll(".product-description");

const observer = new IntersectionObserver(
  (entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("visible"); // Add 'visible' class when in viewport
      } else {
        entry.target.classList.remove("visible"); // Remove 'visible' class when out of viewport
      }
    });
  },
  {
    threshold: 0.1, // Trigger when 10% of the element is visible
  }
);

fadeInElements.forEach((element) => {
  observer.observe(element);
});