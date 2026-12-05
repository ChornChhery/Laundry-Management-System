
        
        document.querySelectorAll('.filter-button').forEach(button => {
            button.addEventListener('click', function() {
                
                document.querySelectorAll('.filter-button').forEach(btn => {
                    btn.classList.remove('active');
                });
                
                this.classList.add('active');

                const filter = this.dataset.filter;
                const bookingCards = document.querySelectorAll('.booking-card');

                bookingCards.forEach(card => {
                    switch(filter) {
                        case 'all':
                            card.style.display = 'block';
                            break;
                            
                        case 'completed':
                            card.style.display = card.dataset.status === 'เสร็จสิ้น' ? 'block' : 'none';
                            break;
                            
                        case 'pending':
                            card.style.display = ['รอเริ่มทำงาน', 'กำลังทำงาน'].includes(card.dataset.status) ? 'block' : 'none';
                            break;
                            
                        case 'cancelled':
                            card.style.display = card.dataset.status === 'ไม่เสร็จ' ? 'block' : 'none';
                            break;
                    }
                });
            });
        });

        
        function sortBookings(option) {
            const bookingGrid = document.querySelector('.booking-grid');
            const bookings = Array.from(bookingGrid.children);
            
            bookings.sort((a, b) => {
                switch(option) {
                    case 'asc':
                        const dateA = new Date(a.querySelector('.booking-date').getAttribute('data-booking-time'));
                        const dateB = new Date(b.querySelector('.booking-date').getAttribute('data-booking-time'));
                        return dateA - dateB;
                    case 'desc':
                        const dateC = new Date(a.querySelector('.booking-date').getAttribute('data-booking-time'));
                        const dateD = new Date(b.querySelector('.booking-date').getAttribute('data-booking-time'));
                        return dateD - dateC;
                    case 'status':
                        const statusA = a.querySelector('.booking-status').textContent.trim();
                        const statusB = b.querySelector('.booking-status').textContent.trim();
                        return statusA.localeCompare(statusB);
                    case 'machine':
                        const machineA = a.querySelector('h3').textContent.trim();
                        const machineB = b.querySelector('h3').textContent.trim();
                        return machineA.localeCompare(machineB);
                    default:
                        return 0;
                }
            });

            bookings.forEach(booking => bookingGrid.appendChild(booking));
        }
