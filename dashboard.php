<?php
// Start session and check if user is logged in
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: index.html');
    exit();
}

$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TravelEase Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <div class="header-left">
                <div class="logo">
                    <i class="fas fa-globe-americas"></i>
                    <h1>TravelEase</h1>
                </div>
            </div>
            <div class="header-right">
                <span>Welcome, <?php echo $user['full_name']; ?></span>
                <button class="btn-secondary" onclick="logout()">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
        </header>

        <nav class="dashboard-nav">
            <button class="nav-btn active" onclick="showTab('destinations')">
                <i class="fas fa-map-marker-alt"></i> Destinations
            </button>
            <button class="nav-btn" onclick="showTab('bookings')">
                <i class="fas fa-suitcase"></i> My Bookings
            </button>
            <button class="nav-btn" onclick="showTab('new-booking')">
                <i class="fas fa-plus-circle"></i> New Booking
            </button>
        </nav>

        <main class="dashboard-main">
            <!-- Destinations Tab -->
            <div id="destinations" class="tab-content active">
                <div class="section-header">
                    <h2>Available Destinations</h2>
                </div>
                <div id="destinationsGrid" class="destinations-grid">
                    <!-- Loaded via JavaScript -->
                </div>
            </div>

            <!-- Bookings Tab -->
            <div id="bookings" class="tab-content">
                <div class="section-header">
                    <h2>My Bookings</h2>
                    <button class="btn-primary" onclick="loadBookings()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="bookings-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Destination</th>
                                <th>Travel Date</th>
                                <th>Travelers</th>
                                <th>Total Price</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="bookingsTableBody">
                            <!-- Loaded via JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- New Booking Tab -->
            <div id="new-booking" class="tab-content">
                <div class="section-header">
                    <h2>Create New Booking</h2>
                </div>
                <form id="bookingForm" class="booking-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Destination</label>
                            <select id="destinationSelect" required>
                                <option value="">Select Destination</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Travel Date</label>
                            <input type="date" id="travelDate" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Traveler Name</label>
                            <input type="text" id="travelerName" required>
                        </div>
                        <div class="form-group">
                            <label>Number of Travelers</label>
                            <input type="number" id="numTravelers" min="1" value="1" required>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-check-circle"></i> Confirm Booking
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        const currentUser = <?php echo json_encode($user); ?>;

        // Load data when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadDestinations();
            loadDestinationOptions();
            loadBookings();
        });

        async function loadDestinations() {
            try {
                const response = await fetch('php/destinations.php');
                const result = await response.json();
                
                if (result.success) {
                    displayDestinations(result.data);
                }
            } catch (error) {
                console.error('Error loading destinations:', error);
            }
        }

        async function loadDestinationOptions() {
            try {
                const response = await fetch('php/destinations.php');
                const result = await response.json();
                
                if (result.success) {
                    const select = document.getElementById('destinationSelect');
                    select.innerHTML = '<option value="">Select Destination</option>';
                    
                    result.data.forEach(destination => {
                        const option = document.createElement('option');
                        option.value = destination.id;
                        option.textContent = `${destination.name} - $${destination.price}`;
                        select.appendChild(option);
                    });
                }
            } catch (error) {
                console.error('Error loading destination options:', error);
            }
        }

        async function loadBookings() {
            try {
                const response = await fetch(`php/bookings.php?user_id=${currentUser.id}`);
                const result = await response.json();
                
                if (result.success) {
                    displayBookings(result.data);
                }
            } catch (error) {
                console.error('Error loading bookings:', error);
            }
        }

        function displayDestinations(destinations) {
            const grid = document.getElementById('destinationsGrid');
            grid.innerHTML = '';

            destinations.forEach(destination => {
                const card = document.createElement('div');
                card.className = 'destination-card';
                card.innerHTML = `
                    <div class="destination-image">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="destination-info">
                        <h3>${destination.name}</h3>
                        <p>${destination.description}</p>
                        <div class="destination-price">$${destination.price}</div>
                        <div class="destination-meta">
                            <span><i class="fas fa-flag"></i> ${destination.country}</span>
                            <span><i class="fas fa-calendar"></i> ${destination.best_season}</span>
                        </div>
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        function displayBookings(bookings) {
            const tbody = document.getElementById('bookingsTableBody');
            tbody.innerHTML = '';

            if (bookings.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">No bookings found</td></tr>';
                return;
            }

            bookings.forEach(booking => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${booking.destination_name}</td>
                    <td>${new Date(booking.travel_date).toLocaleDateString()}</td>
                    <td>${booking.num_travelers}</td>
                    <td>$${booking.total_price}</td>
                    <td class="status-${booking.status}">${booking.status}</td>
                `;
                tbody.appendChild(row);
            });
        }

        document.getElementById('bookingForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const destination_id = document.getElementById('destinationSelect').value;
            const travel_date = document.getElementById('travelDate').value;
            const traveler_name = document.getElementById('travelerName').value;
            const num_travelers = document.getElementById('numTravelers').value;

            try {
                const response = await fetch('php/bookings.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: currentUser.id,
                        destination_id: destination_id,
                        traveler_name: traveler_name,
                        travel_date: travel_date,
                        num_travelers: num_travelers
                    })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Booking created successfully!');
                    this.reset();
                    loadBookings();
                    showTab('bookings');
                } else {
                    alert('Booking failed: ' + result.message);
                }
            } catch (error) {
                alert('Booking error: ' + error.message);
            }
        });

        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all nav buttons
            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Activate corresponding nav button
            event.target.classList.add('active');
        }

        function logout() {
            window.location.href = 'logout.php';
        }
    </script>
</body>
</html>