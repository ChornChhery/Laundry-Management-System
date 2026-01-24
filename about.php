<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About & Contact - Jamoon Laundry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Navigation Tabs */
        .nav-tabs {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 50px;
            flex-wrap: wrap;
        }

        .nav-tab {
            padding: 15px 40px;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50px;
            color: white;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .nav-tab:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .nav-tab.active {
            background: white;
            color: #667eea;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        /* Section Styling */
        .content-section {
            display: none;
            animation: fadeIn 0.5s ease-in;
        }

        .content-section.active {
            display: block;
        }

        .section-title {
            text-align: center;
            font-size: 48px;
            color: white;
            margin-bottom: 60px;
            font-weight: 700;
            text-shadow: 2px 2px 20px rgba(0, 0, 0, 0.2);
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: white;
            border-radius: 2px;
        }

        /* Profile Cards */
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 40px;
            padding: 20px;
        }

        .profile-card {
            background: white;
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .profile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }

        .profile-card:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3);
        }

        .profile-image-wrapper {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }

        .profile-image {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #f0f0f0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            transition: all 0.4s ease;
            position: relative;
            z-index: 2;
        }

        .profile-card:hover .profile-image {
            transform: scale(1.1);
            border-color: #667eea;
        }

        .image-glow {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: 1;
            filter: blur(20px);
        }

        .profile-card:hover .image-glow {
            opacity: 0.6;
        }

        /* Profile Info */
        .profile-info {
            text-align: center;
        }

        .profile-name {
            font-size: 28px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .profile-role {
            font-size: 16px;
            color: #667eea;
            font-weight: 600;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .profile-details {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            margin: 8px 0;
            border-radius: 8px;
            transition: background 0.3s ease;
        }

        .detail-item:hover {
            background: white;
        }

        .detail-icon {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }

        .detail-text {
            color: #555;
            font-size: 15px;
            flex: 1;
            text-align: left;
        }

        /* Social Links */
        .social-links {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 2px solid #f0f0f0;
        }

        .social-link {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
            text-decoration: none;
        }

        .social-link:hover {
            transform: translateY(-5px) scale(1.1);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.5);
        }

        .social-link.facebook:hover { background: #1877f2; }
        .social-link.instagram:hover { background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); }
        .social-link.line:hover { background: #00b900; }
        .social-link.email:hover { background: #ea4335; }

        /* Project Responsibilities Section */
        .responsibilities {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            border-radius: 15px;
            padding: 25px;
            margin-top: 25px;
            border: 2px solid rgba(102, 126, 234, 0.1);
        }

        .responsibilities-title {
            color: #667eea;
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .responsibility-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            margin: 8px 0;
            background: white;
            border-radius: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .responsibility-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
        }

        .responsibility-item i {
            color: #4caf50;
            font-size: 16px;
        }

        .responsibility-item span {
            color: #555;
            font-size: 14px;
            font-weight: 500;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
                padding: 10px;
            }

            .section-title {
                font-size: 36px;
            }

            .nav-tab {
                padding: 12px 25px;
                font-size: 16px;
            }

            .profile-card {
                padding: 30px 20px;
            }

            .profile-image {
                width: 150px;
                height: 150px;
            }

            .image-glow {
                width: 170px;
                height: 170px;
            }
        }

        /* Back Button */
        .back-button {
            position: fixed;
            top: 30px;
            left: 30px;
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
            font-size: 24px;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            z-index: 1000;
            text-decoration: none;
        }

        .back-button:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    <a href="dashboard.php" class="back-button">
        <i class="fas fa-arrow-left"></i>
    </a>

    <div class="container">
        <!-- Navigation Tabs -->
        <div class="nav-tabs">
            <button class="nav-tab active" data-section="about">
                <i class="fas fa-users"></i> About Us
            </button>
            <button class="nav-tab" data-section="contact">
                <i class="fas fa-envelope"></i> Contact Us
            </button>
        </div>

        <!-- About Section -->
        <section id="about" class="content-section active">
            <h1 class="section-title">Meet Our Team</h1>
            <div class="profile-grid">
                <!-- Profile Card 1 -->
                <div class="profile-card">
                    <div class="profile-image-wrapper">
                        <div class="image-glow"></div>
                        <img src="jame.JPG" alt="Mr. Chhery Chorn" class="profile-image">
                    </div>
                    <div class="profile-info">
                        <h2 class="profile-name">Mr. Chhery Chorn</h2>
                        <p class="profile-role">Full Stack Developer</p>
                        <div class="profile-details">
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-id-card"></i>
                                </div>
                                <span class="detail-text">Student ID: 6520310203</span>
                            </div>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-birthday-cake"></i>
                                </div>
                                <span class="detail-text">Age: 22 Years</span>
                            </div>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <span class="detail-text">Faculty of Science and Technology</span>
                            </div>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-university"></i>
                                </div>
                                <span class="detail-text">Prince of Songkla University, Pattani Campus</span>
                            </div>
                        </div>
                        
                        <!-- Project Responsibilities -->
                        <div class="responsibilities">
                            <h3 class="responsibilities-title">
                                <i class="fas fa-tasks"></i> Project Responsibilities
                            </h3>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>ER Diagram Design</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Database Architecture</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Project Design & Planning</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Frontend Development</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Backend Development</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Complete Codebase Implementation</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Card 2 -->
                <div class="profile-card">
                    <div class="profile-image-wrapper">
                        <div class="image-glow"></div>
                        <img src="moon.JPG" alt="Mrs. Maimoon Dangdo" class="profile-image">
                    </div>
                    <div class="profile-info">
                        <h2 class="profile-name">Mrs. Maimoon Dangdo</h2>
                        <p class="profile-role">UX/UI Designer & Documentation Specialist</p>
                        <div class="profile-details">
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-id-card"></i>
                                </div>
                                <span class="detail-text">Student ID: 6520310134</span>
                            </div>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-birthday-cake"></i>
                                </div>
                                <span class="detail-text">Age: 22 Years</span>
                            </div>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <span class="detail-text">Faculty of Science and Technology</span>
                            </div>
                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-university"></i>
                                </div>
                                <span class="detail-text">Prince of Songkla University, Pattani Campus</span>
                            </div>
                        </div>
                        
                        <!-- Project Responsibilities -->
                        <div class="responsibilities">
                            <h3 class="responsibilities-title">
                                <i class="fas fa-tasks"></i> Project Responsibilities
                            </h3>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>UX/UI Design</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Frontend Design Implementation</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>User Interface Optimization</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Project Documentation</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Presentation Slides Creation</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Technical Writing & Reports</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact Section -->
        <section id="contact" class="content-section">
            <h1 class="section-title">Get In Touch</h1>
            <div class="profile-grid">
                <!-- Contact Card 1 -->
                <div class="profile-card">
                    <div class="profile-image-wrapper">
                        <div class="image-glow"></div>
                        <img src="jame.JPG" alt="Mr. Chhery Chorn" class="profile-image">
                    </div>
                    <div class="profile-info">
                        <h2 class="profile-name">Mr. Chhery Chorn</h2>
                        <p class="profile-role">Full Stack Developer</p>
                        <div class="social-links">
                            <a href="https://www.facebook.com/chorn.chhery" target="_blank" class="social-link facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://www.instagram.com/_jame_isme?igsh=MTlwZjJtNXlnYXhocQ%3D%3D" target="_blank" class="social-link instagram">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" target="_blank" class="social-link line">
                                <i class="fab fa-line"></i>
                            </a>
                            <a href="mailto:chherychorn@gmail.com" class="social-link email">
                                <i class="fas fa-envelope"></i>
                            </a>
                        </div>
                        
                        <!-- Project Contributions -->
                        <div class="responsibilities">
                            <h3 class="responsibilities-title">
                                <i class="fas fa-code"></i> Technical Contributions
                            </h3>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Full Stack Architecture</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Database Design & Implementation</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>API Development</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Card 2 -->
                <div class="profile-card">
                    <div class="profile-image-wrapper">
                        <div class="image-glow"></div>
                        <img src="moon.JPG" alt="Mrs. Maimoon Dangdo" class="profile-image">
                    </div>
                    <div class="profile-info">
                        <h2 class="profile-name">Mrs. Maimoon Dangdo</h2>
                        <p class="profile-role">UX/UI Designer & Documentation Specialist</p>
                        <div class="social-links">
                            <a href="https://www.facebook.com/maimoon.dangdo" target="_blank" class="social-link facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://www.instagram.com/mmoonnn3?igsh=OTllZGtqNWt4ZDVl" target="_blank" class="social-link instagram">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" target="_blank" class="social-link line">
                                <i class="fab fa-line"></i>
                            </a>
                            <a href="mailto:maimoon2546@gmail.com" class="social-link email">
                                <i class="fas fa-envelope"></i>
                            </a>
                        </div>
                        
                        <!-- Project Contributions -->
                        <div class="responsibilities">
                            <h3 class="responsibilities-title">
                                <i class="fas fa-palette"></i> Design Contributions
                            </h3>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>User Interface Design</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Documentation & Presentation</span>
                            </div>
                            <div class="responsibility-item">
                                <i class="fas fa-check-circle"></i>
                                <span>User Experience Research</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.querySelectorAll('.nav-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Remove active class from all tabs
                document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
                // Add active class to clicked tab
                this.classList.add('active');
                
                // Hide all sections
                document.querySelectorAll('.content-section').forEach(section => {
                    section.classList.remove('active');
                });
                
                // Show selected section
                const sectionId = this.getAttribute('data-section');
                document.getElementById(sectionId).classList.add('active');
            });
        });
    </script>
</body>
</html>