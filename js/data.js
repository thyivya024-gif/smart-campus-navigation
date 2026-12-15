
// =========================================================
// MSU CAMPUS NAVIGATOR - CAMPUS DESTINATION DATA
// =========================================================
// Categories:
// food, shops, facilities, sports, parking, student
//
// Images are loaded from the official MSU website where
// available. Some campus locations use a shared campus image.
// =========================================================

const MSU_CAMPUS_IMAGE =
  "https://res.cloudinary.com/iml/image/upload/w_1024,c_scale/g_south_east,l_INP-SP_qdlyvd/w_1024,c_scale/w_1024,c_scale/v1673353126/widgetdocs/MSU_Campus_Photo_gufao8.jpg";

const MSU_USQUARE_IMAGE =
  "https://commons.wikimedia.org/wiki/Special:FilePath/MSU%20U-Square.jpg";

const MSU_CAMPUS_DESTINATIONS = [
  // FOOD AND DINING
  {
    id: "the-hub",
    name: "The Hub",
    category: "food",
    categoryLabel: "Food & Dining",
    location: "Campus dining area",
    description: "A campus dining destination where students can take a break and enjoy food between activities.",
    keywords: "food dining meal eat restaurant lunch",
    image: "https://www.msu.edu.my/files/files/campus-life/dining-services/TheHub.jpg"
  },
  {
    id: "subway",
    name: "Subway",
    category: "food",
    categoryLabel: "Food & Dining",
    location: "U-Plaza Entrepreneurship Street",
    description: "A sandwich restaurant option for students looking for a quick meal on campus.",
    keywords: "sandwich subway lunch food bread",
    image: "https://www.msu.edu.my/files/files/campus-life/dining-services/Subway.JPG"
  },
  {
    id: "chicken-guy",
    name: "The Chicken Guy",
    category: "food",
    categoryLabel: "Food & Dining",
    location: "Campus dining area",
    description: "A casual dining option for students who want a chicken-based meal.",
    keywords: "chicken food lunch dinner restaurant",
    image: "https://www.msu.edu.my/files/files/campus-life/dining-services/The%20Chicken%20Guy.JPG"
  },
  {
    id: "kfc",
    name: "KFC",
    category: "food",
    categoryLabel: "Food & Dining",
    location: "Campus dining area",
    description: "A familiar fast-food option for a quick meal during your campus day.",
    keywords: "kfc fried chicken fast food meal",
    image: "https://www.msu.edu.my/files/files/campus-life/dining-services/KFC.JPG"
  },
  {
    id: "q-bistro",
    name: "Q-Bistro",
    category: "food",
    categoryLabel: "Food & Dining",
    location: "Campus dining area",
    description: "A dining option for students who want a place to eat between classes.",
    keywords: "q bistro food meal dining restaurant",
    image: "https://www.msu.edu.my/files/files/campus-life/dining-services/q-bistro.jpg"
  },
  {
    id: "cinnamon-cafe",
    name: "Cinnamon Café",
    category: "food",
    categoryLabel: "Food & Dining",
    location: "Campus dining area",
    description: "A campus café option for refreshments and a break from your studies.",
    keywords: "cinnamon cafe coffee drinks food",
    image: "https://www.msu.edu.my/files/files/campus-life/dining-services/Cinnamon-Cafe.jpg"
  },
  {
    id: "starbucks",
    name: "Starbucks",
    category: "food",
    categoryLabel: "Food & Dining",
    location: "Campus area — confirm current location",
    description: "Search for Starbucks and check its current campus availability before visiting.",
    keywords: "starbucks coffee tea drinks cafe",
    image: MSU_USQUARE_IMAGE
  },

  // SHOPS AND ESSENTIALS
  {
    id: "mynews",
    name: "myNEWS",
    category: "shops",
    categoryLabel: "Shops & Essentials",
    location: "U-Plaza Entrepreneurship Street",
    description: "A convenience store for everyday essentials and quick purchases.",
    keywords: "mynews convenience shop store snacks drinks",
    image: "https://www.msu.edu.my/files/files/campus-life/store/mynews.jpg"
  },
  {
    id: "bila-bila",
    name: "BilaBila Mart",
    category: "shops",
    categoryLabel: "Shops & Essentials",
    location: "Campus convenience store",
    description: "A convenient stop for everyday items and quick shopping.",
    keywords: "bilabila bila bila mart shop groceries essentials",
    image: "https://www.msu.edu.my/files/files/campus-life/store/bila2.jpg"
  },
  {
    id: "u-shop",
    name: "U-Shop",
    category: "shops",
    categoryLabel: "Shops & Essentials",
    location: "U-Plaza Entrepreneurship Street",
    description: "A campus shopping destination for useful everyday items. Check locally for the current range of products.",
    keywords: "u shop convenience shopping supplies",
    image: MSU_USQUARE_IMAGE
  },
  {
    id: "u-print",
    name: "U-Print",
    category: "shops",
    categoryLabel: "Shops & Essentials",
    location: "Campus service area",
    description: "A directory entry for students looking for printing-related services. Confirm the current service location on campus.",
    keywords: "print printing photocopy document assignment",
    image: MSU_CAMPUS_IMAGE
  },
  {
    id: "eye-centre",
    name: "MSU Eye Centre",
    category: "facilities",
    categoryLabel: "Campus Facilities",
    location: "U-Plaza Entrepreneurship Street",
    description: "An eye-care facility listed among MSU's campus commercial and service destinations.",
    keywords: "eye centre eye care optical glasses vision",
    image: MSU_CAMPUS_IMAGE
  },

  // CAMPUS FACILITIES
  {
    id: "campus-main",
    name: "Main Campus",
    category: "facilities",
    categoryLabel: "Campus Facilities",
    location: "MSU Shah Alam",
    description: "Explore the main university campus and plan your next stop around the university.",
    keywords: "main campus university building msu shah alam",
    image: MSU_CAMPUS_IMAGE
  },
  {
    id: "smoke-free-campus",
    name: "Smoke-Free Campus",
    category: "facilities",
    categoryLabel: "Campus Facilities",
    location: "University campus",
    description: "A campus-wide health and wellbeing initiative. Follow university signs and current campus rules.",
    keywords: "smoke free health safety campus",
    image: MSU_CAMPUS_IMAGE
  },
  {
    id: "medical-centre",
    name: "MSU Medical Centre",
    category: "facilities",
    categoryLabel: "Campus Facilities",
    location: "MSU campus area",
    description: "A medical facility associated with MSU. Confirm the service you need and its current entrance before travelling.",
    keywords: "medical centre health doctor healthcare clinic",
    image: "https://commons.wikimedia.org/wiki/Special:FilePath/MSU%20Medical%20Centre%20and%20The%20Residence.jpg"
  },

  // SPORTS AND FITNESS
  {
    id: "futsal-court",
    name: "Futsal Court",
    category: "sports",
    categoryLabel: "Sports & Fitness",
    location: "Campus sports facilities",
    description: "A sports facility for futsal and physical activity. Check booking and access arrangements before use.",
    keywords: "futsal football sports court exercise",
    image: "https://www.msu.edu.my/files/files/campus-life/sport-facility/Futsal%20Court.JPG"
  },
  {
    id: "u-square-court",
    name: "U-Square Court",
    category: "sports",
    categoryLabel: "Sports & Fitness",
    location: "U-Square area",
    description: "An outdoor student activity space. Check campus arrangements for events and sports use.",
    keywords: "u square court student activity sports outdoor",
    image: "https://www.msu.edu.my/files/files/campus-life/sport-facility/Student%20Activity%20Area.JPG"
  },
  {
    id: "swimming-pool",
    name: "Swimming Pool",
    category: "sports",
    categoryLabel: "Sports & Fitness",
    location: "Campus sports facilities",
    description: "A swimming facility. Verify opening hours, access and any booking requirements before visiting.",
    keywords: "swimming pool swim exercise fitness water",
    image: "https://www.msu.edu.my/files/files/campus-life/sport-facility/Swimming%20Pool.JPG"
  },
  {
    id: "residence-gym",
    name: "Residence Gymnasium",
    category: "sports",
    categoryLabel: "Sports & Fitness",
    location: "The Residence",
    description: "A gymnasium facility associated with the Residence. Check access arrangements and opening hours.",
    keywords: "gym gymnasium fitness weights workout residence",
    image: "https://www.msu.edu.my/files/files/campus-life/fitness-centre/Gymnasium.JPG"
  },
  {
    id: "management-gym",
    name: "Management Tower Gym",
    category: "sports",
    categoryLabel: "Sports & Fitness",
    location: "Management Tower, Level 4",
    description: "A gymnasium listed in MSU's fitness facilities. Confirm access eligibility before visiting.",
    keywords: "management tower gym level 4 fitness workout",
    image: "https://www.msu.edu.my/files/files/campus-life/fitness-centre/Gymnasium2.jpg"
  },
  {
    id: "xtreme-park",
    name: "Xtreme Park",
    category: "sports",
    categoryLabel: "Sports & Fitness",
    location: "Campus recreation area",
    description: "A recreational destination to look up when exploring sports and activities around MSU.",
    keywords: "xtreme park recreation activities outdoor sports",
    image: MSU_USQUARE_IMAGE
  },

  // PARKING
  {
    id: "open-parking",
    name: "Open-Air Car Park",
    category: "parking",
    categoryLabel: "Parking",
    location: "Open parking area under the highway bridge",
    description: "An open-air parking option. Follow posted parking rules and check whether a season sticker is required.",
    keywords: "open parking car park vehicle under highway bridge",
    image: "https://www.msu.edu.my/files/files/campus-life/parking/Open%20Space%20Car%20Park.jpg"
  },
  {
    id: "management-parking",
    name: "Management Tower Parking",
    category: "parking",
    categoryLabel: "Parking",
    location: "Management Tower basement",
    description: "A covered parking facility. Follow on-site signs and any university parking requirements.",
    keywords: "management tower covered basement parking car park",
    image: "https://www.msu.edu.my/files/files/campus-life/parking/Basement%20Parking%20Lot.jpg"
  },
  {
    id: "oku-parking",
    name: "OKU Parking",
    category: "parking",
    categoryLabel: "Parking",
    location: "Designated accessible parking bays",
    description: "Accessible parking bays for eligible users. Please keep these designated spaces clear for those who need them.",
    keywords: "oku disabled accessible wheelchair parking",
    image: "https://www.msu.edu.my/files/files/campus-life/parking/Parking%20for%20OKU.jpg"
  },

  // STUDENT SERVICES
  {
    id: "scd-reception",
    name: "SCD Reception",
    category: "student",
    categoryLabel: "Student Services",
    location: "Student services area",
    description: "A reception area for students seeking information about the relevant student services.",
    keywords: "scd reception student information help",
    image: "https://www.msu.edu.my/files/files/campus-life/scd/SCD%201.jpg"
  },
  {
    id: "student-lounge",
    name: "Student Lounge",
    category: "student",
    categoryLabel: "Student Services",
    location: "Student services area",
    description: "A space for students to relax between classes or take a short break.",
    keywords: "student lounge rest relax break seating",
    image: "https://www.msu.edu.my/files/files/campus-life/scd/SCD%202.jpg"
  },
  {
    id: "discussion-room",
    name: "Discussion Room",
    category: "student",
    categoryLabel: "Student Services",
    location: "Student services area",
    description: "A discussion space that may be useful for collaborative study and group conversations. Check booking rules.",
    keywords: "discussion room study group meeting teamwork",
    image: "https://www.msu.edu.my/files/files/campus-life/scd/SCD%203.jpg"
  },
  {
    id: "support-centre",
    name: "Student Support Centre",
    category: "student",
    categoryLabel: "Student Services",
    location: "Student services area",
    description: "A student support destination. Contact the university to confirm the service you need and its location.",
    keywords: "student support help assistance advice centre",
    image: "https://www.msu.edu.my/files/files/campus-life/scd/SCD%207.jpg"
  },
  {
    id: "counselling",
    name: "Counselling Rooms",
    category: "student",
    categoryLabel: "Student Services",
    location: "Student services area",
    description: "A counselling-related facility. Check appointment arrangements and contact the appropriate university office.",
    keywords: "counselling counselling room student wellbeing support",
    image: "https://www.msu.edu.my/files/files/campus-life/scd/SCD%208.jpg"
  },
  {
    id: "green-screen",
    name: "Green Screen Studio",
    category: "student",
    categoryLabel: "Student Services",
    location: "Student services area",
    description: "A green-screen space listed among MSU student facilities, suitable for media-related activities where access is permitted.",
    keywords: "green screen studio media video production photography",
    image: "https://www.msu.edu.my/files/files/campus-life/scd/SCD%2010.jpeg"
  },
  {
    id: "unwinding-space",
    name: "Student Unwinding Space",
    category: "student",
    categoryLabel: "Student Services",
    location: "Student services area",
    description: "A designated place to unwind and take a break from academic activities.",
    keywords: "unwinding space relax rest student break",
    image: "https://www.msu.edu.my/files/files/campus-life/scd/SCD%2011.jpg"
  },
  {
    id: "self-laundry",
    name: "Self-Service Laundry",
    category: "student",
    categoryLabel: "Student Services",
    location: "Residence area",
    description: "A laundry facility for student convenience. Check operating instructions and payment requirements on site.",
    keywords: "laundry washing machine residence washing clothes",
    image: "https://www.msu.edu.my/files/files/campus-life/link/Pic%201.jpg"
  },
  {
    id: "courier-service",
    name: "Courier & Dry Cleaning",
    category: "student",
    categoryLabel: "Student Services",
    location: "Residence area",
    description: "A service listing for courier and dry-cleaning needs. Confirm current availability and operating hours.",
    keywords: "courier parcel delivery dry cleaning clothes",
    image: "https://www.msu.edu.my/files/files/campus-life/link/Pic%202.JPG"
  },
  {
    id: "residence-lounge",
    name: "Residence Lounge",
    category: "student",
    categoryLabel: "Student Services",
    location: "The Residence",
    description: "A shared lounge space associated with the student residence.",
    keywords: "residence lounge accommodation rest students",
    image: "https://www.msu.edu.my/files/files/campus-life/link/Pic%205.jpg"
  },
  {
    id: "sky-terrace",
    name: "Sky Terrace",
    category: "student",
    categoryLabel: "Student Services",
    location: "Residence area",
    description: "A terrace space listed among the Residence facilities. Follow posted access and safety requirements.",
    keywords: "sky terrace terrace outdoor residence view",
    image: "https://www.msu.edu.my/files/files/campus-life/link/Pic%207.jpg"
  },
  {
    id: "international-seminar",
    name: "International Student Seminar Room",
    category: "student",
    categoryLabel: "Student Services",
    location: "International student services area",
    description: "A seminar room associated with international student facilities. Check room access and scheduling.",
    keywords: "international student seminar room meeting event",
    image: "https://www.msu.edu.my/files/files/campus-life/int-students/Int%201.jpg"
  },
  {
    id: "international-waiting",
    name: "International Student Waiting Area",
    category: "student",
    categoryLabel: "Student Services",
    location: "International student services area",
    description: "A waiting area associated with international student services.",
    keywords: "international student waiting area seating",
    image: "https://www.msu.edu.my/files/files/campus-life/int-students/Int%202.jpg"
  }
];

// Return destinations matching a search term and/or category.
function searchCampusDestinations(query = "", category = "all") {
  const normalizedQuery = String(query).trim().toLowerCase();

  return MSU_CAMPUS_DESTINATIONS.filter((place) => {
    const matchesCategory = category === "all" || place.category === category;

    const searchableText = [
      place.name,
      place.categoryLabel,
      place.location,
      place.description,
      place.keywords
    ].join(" ").toLowerCase();

    const matchesQuery =
      normalizedQuery === "" || searchableText.includes(normalizedQuery);

    return matchesCategory && matchesQuery;
  });
}

// Find a single destination by its ID.
function getCampusDestinationById(id) {
  return MSU_CAMPUS_DESTINATIONS.find((place) => place.id === id) || null;
}

// Return a readable category name.
function getCampusCategoryLabel(category) {
  const labels = {
    all: "All places",
    food: "Food & Dining",
    shops: "Shops & Essentials",
    facilities: "Campus Facilities",
    sports: "Sports & Fitness",
    parking: "Parking",
    student: "Student Services"
  };

  return labels[category] || "Campus Destination";
}

