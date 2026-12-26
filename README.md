# ARIVA – AR-Driven Shopping Experience

**See It Before You Own It.**

![HTML](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![CSS](https://img.shields.io/badge/CSS3-1572B6?logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?logo=javascript&logoColor=black)
![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![Git LFS](https://img.shields.io/badge/Git_LFS-000000?logo=git&logoColor=white)
![AR](https://img.shields.io/badge/Augmented_Reality-FFCC00?logoColor=black)

## Project Overview

ARIVA is an Augmented Reality (AR)-driven e-commerce web application designed to transform traditional online shopping into an interactive and immersive experience.

Unlike conventional e-commerce platforms, ARIVA allows customers to visualize products in 3D and explore their appearance in real-world environments before making a purchase.

The platform integrates Augmented Reality, interactive 3D visualization, voice-based navigation, and essential e-commerce functionalities into a single web application.

## Problem Statement

Traditional online shopping platforms have several limitations:

- Customers cannot accurately visualize product size and appearance.
- Difficulty understanding how furniture fits into real-world spaces.
- Limited interaction with products before purchasing.
- Uncertainty in purchase decisions.
- Potentially higher product return rates.
- Lack of personalized and interactive shopping experiences.

## Project Objectives

- Bridge the gap between online and physical shopping.
- Enable interactive 3D product visualization.
- Integrate Augmented Reality into e-commerce.
- Provide voice-assisted website navigation.
- Improve customer confidence before purchasing.
- Reduce purchase uncertainty.
- Develop a user-friendly and responsive shopping platform.

## Key Features

### 1. Augmented Reality Visualization

- Visualize products in real-world environments on supported devices.
- Explore furniture and other products before purchasing.
- Understand product appearance and spatial suitability.

### 2. Interactive 3D Product Viewer

- Rotate and inspect 3D models.
- Zoom in and out.
- View products from multiple angles.
- Explore 88 integrated 3D models.

### 3. Voice-Based Navigation

- Navigate the shopping platform using voice commands.
- Interact with website features through speech recognition.
- Improve accessibility and hands-free navigation.

### 4. Product Catalogue

- Browse multiple product categories.
- View product images and details.
- Explore products through interactive 3D models.

### 5. Shopping Cart

- Add products to the shopping cart.
- Manage selected products.
- Review products before checkout.

### 6. Wishlist

- Save preferred products.
- Access saved products later.
- Improve the overall shopping experience.

### 7. User Authentication

- User registration.
- User login.
- User profile management.

### 8. Checkout and Order Management

- Review selected products.
- Place demo orders.
- View and manage order information.

### 9. Admin Panel

- Administrative dashboard.
- Order management.
- Product and shopping data management.

### 10. Responsive User Interface

- Desktop and mobile-friendly design.
- Interactive navigation.
- Modern shopping interface.
- Consistent black and yellow colour theme.

## Product Categories

- Furniture
- Chairs and Sofas
- Tables and Desks
- Beds
- Home Decor
- Jewellery
- Cosmetics
- Sunglasses
- Fashion Accessories

## Technology Stack

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| JavaScript | Interactive functionality |
| PHP | Backend processing |
| JSON | Data storage and management |
| Google Model Viewer | 3D and AR visualization |
| Web Speech API | Voice-based navigation |
| Git and GitHub | Version control |
| Git LFS | Large 3D model storage |
| Docker | Containerized deployment support |

## System Requirements

- Windows, macOS or Linux
- Modern web browser
- PHP-enabled local server
- Git and Git LFS (for cloning)
- Internet connection for external libraries
- AR-compatible mobile device for real-world AR visualization

## Installation and Setup

### Method 1: Download as ZIP

1. Open the GitHub repository.
2. Click the **Code** button.
3. Select **Download ZIP**.
4. Extract the downloaded ZIP file.
5. Move the extracted project folder into the local server directory.
6. Start the PHP server.
7. Open the application in your browser.

### Method 2: Clone Using Git LFS (Recommended)

Install Git and Git LFS before cloning.

```bash
git lfs install
```

```bash
git clone https://github.com/Harshitha-775/AR--Driven-Shopping-Experience.git
```

```bash
cd AR--Driven-Shopping-Experience
```

```bash
git lfs pull
```

This ensures that the actual 3D model files are downloaded instead of only LFS pointer files.

## Running the Project Using XAMPP

### Step 1: Install XAMPP

Download and install XAMPP from:

https://www.apachefriends.org/

### Step 2: Move the Project

Copy the extracted project folder into:

```text
C:\xampp\htdocs\
```

### Step 3: Start Apache

- Open the XAMPP Control Panel.
- Start Apache.

### Step 4: Open the Application

Visit:

```text
http://localhost/AR--Driven-Shopping-Experience/
```

## Alternative: Run Using PHP

If PHP is installed and available in your terminal, open CMD inside the project folder and run:

```bash
php -S localhost:8000
```

Open:

```text
http://localhost:8000
```

## Important: Git LFS and 3D Models

This project contains 88 large 3D models stored using Git Large File Storage (Git LFS).

| Component | Availability |
|---|---|
| HTML files | Included |
| CSS files | Included |
| JavaScript files | Included |
| PHP files | Included |
| Product images | Included |
| 3D models | Depends on Git LFS |
| AR functionality | Requires compatible device |

### Downloading 3D Models

GitHub ZIP downloads may contain Git LFS pointer files instead of actual 3D models, depending on the repository's archive settings.

For the best experience, clone the repository using Git LFS.

If you have already cloned the repository, run:

```bash
git lfs pull
```

### Enable 3D Models in ZIP Downloads

Repository owners can enable the following setting:

1. Open the GitHub repository.
2. Navigate to Settings.
3. Open General.
4. Locate Archives.
5. Enable **Include Git LFS objects in archives**.

Note: Downloading actual LFS objects may consume the repository owner's LFS bandwidth allowance.

## Troubleshooting

### 3D Models Are Not Loading

- Ensure Git LFS is installed.
- Run `git lfs pull` inside the cloned repository.
- Verify that the `.glb` files contain actual model data.
- Check the model file paths.
- Run the project through a local server.

### Images Are Not Displaying

- Verify that the image files exist.
- Check the image paths in the source code.
- Ensure the project folder structure is unchanged.

### PHP Files Are Not Working

- Start Apache using XAMPP.
- Access the project through localhost.
- Do not open PHP files directly using a browser.

### Voice Commands Are Not Working

- Allow microphone permissions.
- Use a supported browser.
- Check the microphone settings.

### AR Mode Is Not Working

- Use an AR-compatible mobile device.
- Check camera permissions.
- Use a supported browser.
- Use HTTPS where required by the AR technology.

## Future Enhancements

- AI-powered personalized product recommendations.
- Advanced machine learning integration.
- Improved virtual try-on capabilities.
- Intelligent product recommendations.
- Enhanced voice-based shopping.
- Advanced product analytics.
- Cloud-based database integration.
- Real-time inventory management.

## Project Advantages

- Interactive shopping experience.
- Better product visualization.
- Improved customer confidence.
- Reduced purchase uncertainty.
- Hands-free navigation.
- Integration of emerging technologies.
- Potential to reduce product returns.

## Project Status

**Completed – Academic Project**

The current implementation focuses on AR visualization, interactive 3D models, voice-assisted navigation and core e-commerce functionalities.

## Contributions

Suggestions, improvements and contributions are welcome through GitHub issues and pull requests.

## Repository

[ARIVA – AR-Driven Shopping Experience](https://github.com/Harshitha-775/AR--Driven-Shopping-Experience)

---

**ARIVA – See It Before You Own It.**

## 📝 Project Note

ARIVA was developed as a mini project for academic purposes. Therefore, only a limited number of products have been included to demonstrate its core functionalities.

The project is open for further development. Users and developers are welcome to add more products, enhance existing features, integrate new technologies, and customize the platform according to their requirements.
