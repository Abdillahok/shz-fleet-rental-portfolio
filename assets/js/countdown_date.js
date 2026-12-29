/*------------------------------------------------------------------
	Countdown
	-------------------------------------------------------------------*/
 
	var endDate = "march 22, 2017";
	$('.countdown').countdown({
	  date: endDate,
	  render: function(data) {
		var $el = $(this.el);
		$el.empty();
		
		var $days = $('<div>').addClass('countdown-amount').text(this.leadingZeros(data.days, 2) + " ").append($('<span>').addClass('countdown-period').text('Days'));
		var $hours = $('<div>').addClass('countdown-amount').text(this.leadingZeros(data.hours, 2) + " ").append($('<span>').addClass('countdown-period').text('Hours'));
		var $mins = $('<div>').addClass('countdown-amount').text(this.leadingZeros(data.min, 2) + " ").append($('<span>').addClass('countdown-period').text('Minutes'));
		var $secs = $('<div>').addClass('countdown-amount').text(this.leadingZeros(data.sec, 2) + " ").append($('<span>').addClass('countdown-period').text('Seconds'));
		
		$el.append($days).append($hours).append($mins).append($secs);
	  }
	});	