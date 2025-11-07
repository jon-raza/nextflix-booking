// simple seat selection UI placeholder - use with seat_status API
function loadBooked(showtimeId, callback){
  fetch('/api/seat_status.php?showtime='+showtimeId).then(r=>r.json()).then(callback);
}
