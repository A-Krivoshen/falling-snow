/**
 * Canvas snow. One temporary config object, then it is removed.
 *
 * Full-screen dates, reduced motion, and the visitor switch are applied here
 * so a cached HTML page cannot keep snow on past the season.
 */
( function ( window, document ) {
	'use strict';

	var cfg = window.krivosheinSnowConfig || null;
	if ( window.krivosheinSnowConfig ) {
		try {
			delete window.krivosheinSnowConfig;
		} catch ( err ) {
			window.krivosheinSnowConfig = undefined;
		}
	}

	var STORE = 'krivoshein-snow-off';
	var SCHEMES = {
		classic: [ '#e23b3b', '#f2c14e', '#3aa76d', '#3b6fe2' ],
		warm: [ '#e23b3b', '#f28a2e', '#f2c14e', '#fff4d6' ],
		cool: [ '#7ec8ff', '#ffffff', '#b9a7ff', '#5ee0c5' ],
		rainbow: [ '#e23b3b', '#f28a2e', '#f2c14e', '#3aa76d', '#3b6fe2', '#b14ed6' ]
	};

	function mobileOn() {
		return !!( window.matchMedia && window.matchMedia( '(max-width: 781px)' ).matches );
	}

	function motionOn() {
		return !!( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function storedOff() {
		try {
			return window.localStorage.getItem( STORE ) === '1';
		} catch ( err ) {
			return false;
		}
	}

	function setStoredOff( off ) {
		try {
			if ( off ) {
				window.localStorage.setItem( STORE, '1' );
			} else {
				window.localStorage.removeItem( STORE );
			}
		} catch ( err ) {
			return;
		}
	}

	function zonedParts( timeZone ) {
		var now = new Date();
		var offset = /^([+-])(\d{2}):(\d{2})$/.exec( timeZone || '' );
		if ( offset ) {
			var minutes = ( ( +offset[ 2 ] * 60 ) + ( +offset[ 3 ] ) ) * ( offset[ 1 ] === '-' ? -1 : 1 );
			var shifted = new Date( now.getTime() + minutes * 60000 );
			return { month: shifted.getUTCMonth() + 1, day: shifted.getUTCDate() };
		}
		try {
			var fmt = new Intl.DateTimeFormat( 'en-US', {
				timeZone: timeZone || 'UTC',
				month: 'numeric',
				day: 'numeric'
			} );
			var parts = fmt.formatToParts( now );
			var month = now.getMonth() + 1;
			var day = now.getDate();
			var i;
			for ( i = 0; i < parts.length; i++ ) {
				if ( parts[ i ].type === 'month' ) {
					month = parseInt( parts[ i ].value, 10 );
				}
				if ( parts[ i ].type === 'day' ) {
					day = parseInt( parts[ i ].value, 10 );
				}
			}
			return { month: month, day: day };
		} catch ( err ) {
			return { month: now.getMonth() + 1, day: now.getDate() };
		}
	}

	/**
	 * Same window as Krivoshein_Snow_Schedule::contains(), including a year wrap.
	 *
	 * @param {Object} schedule Saved window.
	 * @param {{month:number,day:number}=} when Optional calendar day for tests.
	 * @return {boolean} Whether snow is in season.
	 */
	function inSeason( schedule, when ) {
		if ( ! schedule || ! schedule.enabled ) {
			return true;
		}
		var month;
		var day;
		if ( when && when.month && when.day ) {
			month = when.month;
			day = when.day;
		} else {
			var parts = zonedParts( schedule.timezone );
			month = parts.month;
			day = parts.day;
		}
		var current = month * 32 + day;
		var start = schedule.start.month * 32 + schedule.start.day;
		var end = schedule.end.month * 32 + schedule.end.day;
		if ( start <= end ) {
			return current >= start && current <= end;
		}
		return current >= start || current <= end;
	}

	function makeFlake( size ) {
		var canvas = document.createElement( 'canvas' );
		var px = Math.ceil( size * 2 );
		canvas.width = px;
		canvas.height = px;
		var pen = canvas.getContext( '2d' );
		var cx = px / 2;
		var cy = px / 2;
		var reach = size * 0.92;
		var arm;
		pen.strokeStyle = '#fff';
		pen.lineCap = 'round';
		pen.lineWidth = Math.max( 1, size * 0.11 );
		for ( arm = 0; arm < 6; arm++ ) {
			var angle = arm * Math.PI / 3;
			var tipX = cx + Math.cos( angle ) * reach;
			var tipY = cy + Math.sin( angle ) * reach;
			pen.beginPath();
			pen.moveTo( cx, cy );
			pen.lineTo( tipX, tipY );
			pen.stroke();
			var branch;
			for ( branch = 1; branch <= 2; branch++ ) {
				var along = branch / 3;
				var bx = cx + Math.cos( angle ) * reach * along;
				var by = cy + Math.sin( angle ) * reach * along;
				var len = reach * 0.26;
				pen.beginPath();
				pen.moveTo( bx, by );
				pen.lineTo( bx + Math.cos( angle + 0.65 ) * len, by + Math.sin( angle + 0.65 ) * len );
				pen.moveTo( bx, by );
				pen.lineTo( bx + Math.cos( angle - 0.65 ) * len, by + Math.sin( angle - 0.65 ) * len );
				pen.stroke();
			}
		}
		return canvas;
	}

	function tint( sprite, color ) {
		var copy = document.createElement( 'canvas' );
		copy.width = sprite.width;
		copy.height = sprite.height;
		var pen = copy.getContext( '2d' );
		pen.drawImage( sprite, 0, 0 );
		pen.globalCompositeOperation = 'source-in';
		pen.fillStyle = color;
		pen.fillRect( 0, 0, copy.width, copy.height );
		return copy;
	}

	function Engine( canvas, getOptions ) {
		this.canvas = canvas;
		this.getOptions = getOptions;
		this.ctx = canvas.getContext( '2d', { alpha: true } );
		this.parts = [];
		this.sprites = [];
		this.tints = {};
		this.wanted = true;
		this.onScreen = getOptions().mode !== 'block';
		this.looping = false;
		this.raf = 0;
		this.last = 0;
		this.w = 0;
		this.h = 0;
		this.dpr = 1;
		this.drift = [];
		this.pointer = null;
		this.gust = 0;
		this.gustTarget = 0;
		this.gustHold = 1;
		this.gustTime = 0;
		this.scrollY = window.pageYOffset || 0;
		this.scrollDelta = 0;
		this.frames = 0;
		this.fpsMark = 0;
		this.fpsReady = false;
		this.budget = 0;
		this.resizeTimer = 0;
		var self = this;
		if ( document && this.sprites ) {
			var sizes = [ 10, 16, 22, 30 ];
			var s;
			for ( s = 0; s < sizes.length; s++ ) {
				this.sprites.push( makeFlake( sizes[ s ] ) );
			}
		}
		this.onResize = function () {
			clearTimeout( self.resizeTimer );
			self.resizeTimer = setTimeout( function () {
				self.layout( true );
			}, 120 );
		};
		this.onHide = function () {
			self.kick();
		};
		this.onPointer = function ( event ) {
			var opt = self.getOptions();
			if ( ! opt.cursor ) {
				self.pointer = null;
				return;
			}
			var rect = self.canvas.getBoundingClientRect();
			if ( event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom ) {
				self.pointer = null;
				return;
			}
			self.pointer = { x: event.clientX - rect.left, y: event.clientY - rect.top };
		};
		this.onScroll = function () {
			if ( self.getOptions().mode !== 'screen' ) {
				return;
			}
			var y = window.pageYOffset || 0;
			self.scrollDelta += y - self.scrollY;
			self.scrollY = y;
		};
		window.addEventListener( 'resize', this.onResize );
		document.addEventListener( 'visibilitychange', this.onHide );
		window.addEventListener( 'pointermove', this.onPointer, { passive: true } );
		window.addEventListener( 'scroll', this.onScroll, { passive: true } );
	}

	Engine.prototype.spriteFor = function ( index, color ) {
		var key = color + ':' + index;
		if ( ! this.tints[ key ] ) {
			this.tints[ key ] = tint( this.sprites[ index ], color );
		}
		return this.tints[ key ];
	};

	Engine.prototype.targetCount = function () {
		var opt = this.getOptions();
		var count = opt.count;
		if ( opt.mode !== 'preview' && mobileOn() ) {
			if ( ! opt.mobile ) {
				return 0;
			}
			count = opt.mobileCount || Math.round( count * 0.45 );
		}
		if ( opt.density === 'low' ) {
			count *= 0.45;
		} else if ( opt.density === 'high' ) {
			count *= 1.6;
		}
		count = Math.max( 0, Math.round( count ) );
		if ( this.budget && this.budget < count ) {
			count = this.budget;
		}
		return count;
	};

	Engine.prototype.spawn = function ( opt, randomY ) {
		var depth = Math.random();
		if ( opt.layers === 2 ) {
			depth = Math.random() < 0.5 ? 0.2 : 0.85;
		} else {
			var band = Math.floor( Math.random() * 3 );
			depth = band === 0 ? 0.15 : ( band === 1 ? 0.5 : 0.9 );
		}
		return {
			x: Math.random() * Math.max( this.w, 1 ),
			y: randomY ? Math.random() * Math.max( this.h, 1 ) : -12,
			depth: depth,
			sizeT: Math.random(),
			rand: 0.7 + Math.random() * 0.5,
			kind: Math.random() < 0.58 ? 1 : 0,
			colorIndex: Math.floor( Math.random() * 3 ),
			phase: Math.random() * Math.PI * 2,
			spin: ( Math.random() - 0.5 ) * 1.6,
			rot: Math.random() * Math.PI * 2,
			sprite: Math.floor( Math.random() * this.sprites.length )
		};
	};

	Engine.prototype.fit = function ( randomY ) {
		var opt = this.getOptions();
		var count = this.targetCount();
		while ( this.parts.length > count ) {
			this.parts.pop();
		}
		while ( this.parts.length < count ) {
			this.parts.push( this.spawn( opt, randomY !== false ) );
		}
		var bins = Math.max( 8, Math.round( this.w / 18 ) );
		if ( this.drift.length !== bins ) {
			var next = [];
			var i;
			for ( i = 0; i < bins; i++ ) {
				next.push( this.drift[ Math.floor( i * this.drift.length / bins ) ] || 0 );
			}
			this.drift = next;
		}
	};

	Engine.prototype.layout = function ( randomMissing ) {
		var rect = this.canvas.getBoundingClientRect();
		var w = Math.max( 1, Math.round( rect.width ) );
		var h = Math.max( 1, Math.round( rect.height ) );
		if ( w < 2 || h < 2 || ! this.ctx ) {
			return;
		}
		var dpr = Math.min( window.devicePixelRatio || 1, mobileOn() ? 1.5 : 2 );
		if ( w !== this.w || h !== this.h || dpr !== this.dpr ) {
			this.w = w;
			this.h = h;
			this.dpr = dpr;
			this.canvas.width = Math.round( w * dpr );
			this.canvas.height = Math.round( h * dpr );
			this.ctx.setTransform( dpr, 0, 0, dpr, 0, 0 );
		}
		this.fit( randomMissing );
	};

	Engine.prototype.shouldRun = function () {
		return this.wanted && this.onScreen && ! document.hidden;
	};

	Engine.prototype.observe = function ( el ) {
		var self = this;
		if ( ! ( 'IntersectionObserver' in window ) ) {
			this.onScreen = true;
			return;
		}
		this.observer = new IntersectionObserver( function ( entries ) {
			self.onScreen = !!( entries[ 0 ] && entries[ 0 ].isIntersecting );
			self.kick();
		}, { rootMargin: '80px' } );
		this.observer.observe( el );
	};

	Engine.prototype.kick = function () {
		if ( ! this.shouldRun() ) {
			this.stop( true );
			return;
		}
		this.layout( this.parts.length === 0 );
		this.start();
	};

	Engine.prototype.setWanted = function ( on ) {
		this.wanted = !! on;
		this.kick();
	};

	Engine.prototype.start = function () {
		if ( this.looping ) {
			return;
		}
		this.looping = true;
		this.last = 0;
		var self = this;
		var step = function ( now ) {
			if ( ! self.looping ) {
				return;
			}
			self.frame( now );
			if ( self.looping ) {
				self.raf = window.requestAnimationFrame( step );
			}
		};
		this.raf = window.requestAnimationFrame( step );
	};

	Engine.prototype.stop = function ( clear ) {
		this.looping = false;
		if ( this.raf ) {
			window.cancelAnimationFrame( this.raf );
			this.raf = 0;
		}
		if ( clear && this.ctx && this.w ) {
			this.ctx.clearRect( 0, 0, this.w, this.h );
		}
	};

	Engine.prototype.destroy = function () {
		this.stop( true );
		window.removeEventListener( 'resize', this.onResize );
		document.removeEventListener( 'visibilitychange', this.onHide );
		window.removeEventListener( 'pointermove', this.onPointer );
		window.removeEventListener( 'scroll', this.onScroll );
		if ( this.observer ) {
			this.observer.disconnect();
		}
	};

	Engine.prototype.sampleFps = function ( now ) {
		this.frames++;
		if ( ! this.fpsMark ) {
			this.fpsMark = now;
		}
		if ( now - this.fpsMark < 1000 ) {
			return;
		}
		var fps = this.frames * 1000 / ( now - this.fpsMark );
		this.frames = 0;
		this.fpsMark = now;
		this.canvas.dataset.fps = String( Math.round( fps ) );
		if ( ! this.fpsReady ) {
			this.fpsReady = true;
			return;
		}
		var target = this.targetCount();
		if ( fps < 42 && this.parts.length > 12 ) {
			this.budget = Math.max( 12, Math.floor( this.parts.length * 0.8 ) );
			this.fit( false );
		} else if ( fps > 55 && this.budget && this.budget < target ) {
			this.budget += 2;
			this.fit( false );
		}
	};

	Engine.prototype.frame = function ( now ) {
		var opt = this.getOptions();
		var dt = this.last ? Math.min( 0.05, ( now - this.last ) / 1000 ) : 0.016;
		this.last = now;
		this.sampleFps( now );
		var ctx = this.ctx;
		ctx.clearRect( 0, 0, this.w, this.h );
		this.gustTime += dt;
		if ( this.gustTime > this.gustHold ) {
			this.gustTime = 0;
			this.gustHold = 1.4 + Math.random() * 2.8;
			this.gustTarget = ( Math.random() - 0.35 ) * 70 * Math.min( 1.6, Math.abs( opt.wind ) + 0.35 );
		}
		this.gust += ( this.gustTarget - this.gust ) * Math.min( 1, dt * 0.9 );
		var wind = ( opt.wind || 0 ) * 42 + ( opt.gusts ? this.gust : 0 );
		var parallax = Math.max( -48, Math.min( 48, this.scrollDelta ) );
		this.scrollDelta = 0;
		var i;
		for ( i = 0; i < this.parts.length; i++ ) {
			var flake = this.parts[ i ];
			var depth = flake.depth;
			var speed = opt.speed * ( 16 + depth * 48 ) * flake.rand;
			var sway = opt.sway ? Math.sin( now / 680 + flake.phase ) * ( 10 + depth * 22 ) * dt : 0;
			flake.y += speed * dt + parallax * ( 0.04 + depth * 0.16 );
			flake.x += wind * ( 0.3 + depth * 0.35 ) * dt + sway;
			if ( opt.rotation && ( opt.shape === 'flake' || ( opt.shape === 'mix' && flake.kind ) ) ) {
				flake.rot += flake.spin * dt;
			}
			if ( opt.cursor && this.pointer ) {
				var dx = flake.x - this.pointer.x;
				var dy = flake.y - this.pointer.y;
				var dist = Math.sqrt( dx * dx + dy * dy );
				if ( dist < 96 && dist > 0.4 ) {
					var push = ( 96 - dist ) / 96 * 520 * dt;
					flake.x += dx / dist * push;
					flake.y += dy / dist * push * 0.35;
				}
			}
			if ( flake.y > this.h + 16 ) {
				if ( opt.snowdrift ) {
					this.catchDrift( flake.x, opt );
				}
				flake.y = -16;
				flake.x = Math.random() * this.w;
			}
			if ( flake.x > this.w + 24 ) {
				flake.x = -12;
			} else if ( flake.x < -24 ) {
				flake.x = this.w + 12;
			}
			this.drawFlake( ctx, flake, opt );
		}
		if ( opt.snowdrift ) {
			this.drawDrift( ctx, opt, dt );
		} else if ( this.drift.length ) {
			this.melt( dt * 8 );
		}
		if ( opt.garland && opt.mode === 'preview' ) {
			this.drawLights( ctx, opt, now );
		}
	};

	Engine.prototype.catchDrift = function ( x ) {
		if ( ! this.drift.length || ! this.w ) {
			return;
		}
		var index = Math.max( 0, Math.min( this.drift.length - 1, Math.floor( x / this.w * this.drift.length ) ) );
		var cap = Math.min( 64, this.h * 0.22 );
		this.drift[ index ] = Math.min( cap, this.drift[ index ] + 1.1 );
		if ( index > 0 ) {
			this.drift[ index - 1 ] = Math.min( cap, this.drift[ index - 1 ] + 0.35 );
		}
	};

	Engine.prototype.melt = function ( amount ) {
		var i;
		for ( i = 0; i < this.drift.length; i++ ) {
			this.drift[ i ] = Math.max( 0, this.drift[ i ] - amount );
		}
	};

	Engine.prototype.drawDrift = function ( ctx, opt, dt ) {
		this.melt( dt * 0.35 );
		ctx.beginPath();
		ctx.moveTo( 0, this.h );
		var i;
		for ( i = 0; i < this.drift.length; i++ ) {
			ctx.lineTo( ( i + 0.5 ) / this.drift.length * this.w, this.h - this.drift[ i ] );
		}
		ctx.lineTo( this.w, this.h );
		ctx.closePath();
		ctx.globalAlpha = Math.min( 0.92, opt.opacity );
		ctx.fillStyle = opt.colors[ 0 ] || '#ffffff';
		ctx.fill();
		ctx.globalAlpha = 1;
	};

	Engine.prototype.drawLights = function ( ctx, opt, now ) {
		var colors = SCHEMES[ opt.garlandScheme ] || SCHEMES.classic;
		var gap = 28;
		var count = Math.ceil( this.w / gap );
		var i;
		ctx.strokeStyle = 'rgba(80, 80, 80, 0.35)';
		ctx.lineWidth = 1;
		ctx.beginPath();
		ctx.moveTo( 0, 8 );
		for ( i = 1; i <= count; i++ ) {
			var x = i * gap;
			ctx.quadraticCurveTo( x - gap / 2, i % 2 ? 16 : 4, x, 8 );
		}
		ctx.stroke();
		for ( i = 0; i < count; i++ ) {
			var phase = ( Math.sin( now / 260 + i * 0.9 ) + 1 ) / 2;
			ctx.globalAlpha = 0.35 + phase * 0.65;
			ctx.fillStyle = colors[ i % colors.length ];
			ctx.beginPath();
			ctx.arc( i * gap + gap / 2, 12 + ( i % 2 ? 3 : 0 ), 3.1, 0, Math.PI * 2 );
			ctx.fill();
		}
		ctx.globalAlpha = 1;
	};

	Engine.prototype.drawFlake = function ( ctx, flake, opt ) {
		var depth = flake.depth;
		var size = ( opt.sizeMin + flake.sizeT * Math.max( 0, opt.sizeMax - opt.sizeMin ) ) * ( 0.5 + depth * 0.85 );
		var alpha = opt.opacity * ( 0.35 + depth * 0.6 ) * ( 0.75 + flake.sizeT * 0.25 );
		var color = opt.colors[ flake.colorIndex % opt.colors.length ] || '#ffffff';
		var kind = opt.shape === 'circle' ? 0 : ( opt.shape === 'flake' ? 1 : flake.kind );
		var near = depth > 0.72;
		if ( kind === 0 ) {
			if ( near ) {
				ctx.globalAlpha = alpha * 0.28;
				ctx.fillStyle = color;
				ctx.beginPath();
				ctx.arc( flake.x, flake.y, size * 1.7, 0, Math.PI * 2 );
				ctx.fill();
			}
			ctx.globalAlpha = alpha;
			ctx.fillStyle = color;
			ctx.beginPath();
			ctx.arc( flake.x, flake.y, Math.max( 0.6, size * 0.55 ), 0, Math.PI * 2 );
			ctx.fill();
		} else if ( this.sprites.length ) {
			var sprite = this.spriteFor( flake.sprite, color );
			var draw = Math.max( 4, size * 2.4 );
			if ( near ) {
				ctx.globalAlpha = alpha * 0.22;
				ctx.drawImage( sprite, flake.x - draw * 0.7, flake.y - draw * 0.7, draw * 1.4, draw * 1.4 );
			}
			ctx.save();
			ctx.translate( flake.x, flake.y );
			ctx.rotate( flake.rot );
			ctx.globalAlpha = alpha;
			ctx.drawImage( sprite, -draw / 2, -draw / 2, draw, draw );
			ctx.restore();
		}
		ctx.globalAlpha = 1;
	};

	function removeNode( node ) {
		if ( node && node.parentNode ) {
			node.parentNode.removeChild( node );
		}
	}

	function labelText( config, off ) {
		var pack = config.i18n || {};
		if ( off ) {
			return pack.on || 'Turn snow on';
		}
		return pack.off || 'Turn snow off';
	}

	function viewOptions( config, mode, density ) {
		return {
			mode: mode,
			density: density || 'normal',
			colors: config.colors && config.colors.length ? config.colors : [ '#ffffff' ],
			shape: config.shape || 'mix',
			count: config.count || 0,
			mobile: !! config.mobile,
			mobileCount: config.mobileCount || 0,
			speed: config.speed || 1,
			sizeMin: config.sizeMin || 1,
			sizeMax: config.sizeMax || 2,
			opacity: config.opacity == null ? 0.9 : config.opacity,
			wind: config.wind || 0,
			rotation: !! config.rotation,
			sway: !! config.sway,
			gusts: !! config.gusts,
			layers: config.layers === 2 ? 2 : 3,
			snowdrift: !! config.snowdrift,
			cursor: !! config.cursor,
			garland: mode === 'preview' && !! config.garland,
			garlandScheme: config.garlandScheme || 'classic'
		};
	}

	function Page( config ) {
		this.config = config;
		this.off = storedOff();
		this.engine = null;
		this.blocks = [];
		this.garland = null;
		this.button = null;
	}

	Page.prototype.gates = function ( ignoreOff ) {
		var config = this.config;
		if ( config.reducedMotion && motionOn() ) {
			return false;
		}
		if ( mobileOn() && ! config.mobile ) {
			return false;
		}
		if ( ! ignoreOff && this.off ) {
			return false;
		}
		return true;
	};

	Page.prototype.screenOk = function () {
		return !! this.config.fullscreen && this.gates( false ) && inSeason( this.config.schedule );
	};

	Page.prototype.blockOk = function () {
		return this.gates( false );
	};

	Page.prototype.buttonOk = function () {
		if ( ! this.config.toggle || ! this.gates( true ) ) {
			return false;
		}
		if ( this.config.fullscreen && inSeason( this.config.schedule ) ) {
			return true;
		}
		return !! document.querySelector( '.krivoshein-snow-block' );
	};

	Page.prototype.screenOptions = function () {
		var self = this;
		return function () {
			return viewOptions( self.config, 'screen', 'normal' );
		};
	};

	Page.prototype.sync = function () {
		var self = this;
		if ( this.screenOk() ) {
			if ( ! this.engine ) {
				var canvas = document.createElement( 'canvas' );
				canvas.id = 'krivoshein-snow-screen';
				canvas.className = 'krivoshein-snow-screen';
				canvas.setAttribute( 'aria-hidden', 'true' );
				canvas.style.zIndex = String( this.config.zIndex || 1 );
				document.body.appendChild( canvas );
				this.engine = new Engine( canvas, this.screenOptions() );
			}
			this.engine.setWanted( true );
		} else if ( this.engine ) {
			this.engine.destroy();
			removeNode( this.engine.canvas );
			this.engine = null;
		}
		this.syncGarland( this.screenOk() && !! this.config.garland );
		this.syncBlocks();
		this.syncButton();
		if ( this.button && ! this.button._krivosheinBound ) {
			this.button._krivosheinBound = true;
			this.button.addEventListener( 'click', function () {
				self.off = ! self.off;
				setStoredOff( self.off );
				self.sync();
			} );
		}
	};

	Page.prototype.syncGarland = function ( on ) {
		if ( ! on ) {
			removeNode( this.garland );
			this.garland = null;
			return;
		}
		var count = Math.max( 8, Math.min( 48, Math.round( window.innerWidth / 32 ) ) );
		var scheme = this.config.garlandScheme || 'classic';
		if ( this.garland && this.garland.childNodes.length === count && this.garland.getAttribute( 'data-scheme' ) === scheme ) {
			this.garland.style.zIndex = String( ( this.config.zIndex || 1 ) + 1 );
			return;
		}
		removeNode( this.garland );
		var row = document.createElement( 'div' );
		row.className = 'krivoshein-snow-garland';
		row.setAttribute( 'data-scheme', scheme );
		row.setAttribute( 'aria-hidden', 'true' );
		row.style.zIndex = String( ( this.config.zIndex || 1 ) + 1 );
		var i;
		for ( i = 0; i < count; i++ ) {
			var bulb = document.createElement( 'span' );
			bulb.style.animationDelay = ( i % 6 ) * 0.18 + 's';
			row.appendChild( bulb );
		}
		document.body.appendChild( row );
		this.garland = row;
	};

	Page.prototype.syncBlocks = function () {
		var nodes = document.querySelectorAll( '.krivoshein-snow-block' );
		var i;
		if ( ! this.blockOk() ) {
			for ( i = 0; i < this.blocks.length; i++ ) {
				this.blocks[ i ].engine.destroy();
			}
			this.blocks = [];
			return;
		}
		for ( i = 0; i < nodes.length; i++ ) {
			var node = nodes[ i ];
			var canvas = node.querySelector( '.krivoshein-snow-canvas' );
			if ( ! canvas ) {
				continue;
			}
			var known = null;
			var j;
			for ( j = 0; j < this.blocks.length; j++ ) {
				if ( this.blocks[ j ].node === node ) {
					known = this.blocks[ j ];
				}
			}
			if ( ! known ) {
				var density = node.getAttribute( 'data-density' ) || 'normal';
				var config = this.config;
				var engine = new Engine( canvas, function () {
					return viewOptions( config, 'block', density );
				} );
				engine.observe( node );
				known = { node: node, engine: engine };
				this.blocks.push( known );
			}
			known.mark = true;
			known.engine.setWanted( true );
		}
		var next = [];
		for ( i = 0; i < this.blocks.length; i++ ) {
			if ( this.blocks[ i ].mark ) {
				this.blocks[ i ].mark = false;
				next.push( this.blocks[ i ] );
			} else {
				this.blocks[ i ].engine.destroy();
			}
		}
		this.blocks = next;
	};

	Page.prototype.syncButton = function () {
		if ( ! this.buttonOk() ) {
			removeNode( this.button );
			this.button = null;
			return;
		}
		if ( ! this.button ) {
			this.button = document.createElement( 'button' );
			this.button.type = 'button';
			document.body.appendChild( this.button );
		}
		var position = this.config.togglePosition || 'bottom-left';
		var icon = this.config.toggleStyle === 'icon';
		var text = labelText( this.config, this.off );
		this.button.className = 'krivoshein-snow-toggle is-' + position + ( icon ? ' is-icon' : '' );
		this.button.style.zIndex = String( ( this.config.zIndex || 1 ) + 2 );
		this.button.setAttribute( 'aria-pressed', this.off ? 'true' : 'false' );
		if ( icon ) {
			this.button.textContent = '\u2744';
			this.button.setAttribute( 'aria-label', text );
		} else {
			this.button.textContent = text;
			this.button.removeAttribute( 'aria-label' );
		}
	};

	var page = null;
	var previewEngine = null;
	var previewOpt = null;
	var resizeTimer = 0;

	function onPreview( event ) {
		var canvas = document.getElementById( 'krivoshein-snow-preview' );
		if ( ! canvas || ! event.detail ) {
			return;
		}
		previewOpt = event.detail;
		previewOpt.mode = 'preview';
		if ( ! previewEngine ) {
			previewEngine = new Engine( canvas, function () {
				return previewOpt;
			} );
		}
		previewEngine.setWanted( ! previewOpt.paused );
	}

	function boot() {
		if ( ! document || ! document.addEventListener ) {
			return;
		}
		document.addEventListener( 'krivoshein-snow-preview', onPreview );
		if ( ! cfg ) {
			return;
		}
		page = new Page( cfg );
		var begin = function () {
			page.sync();
		};
		if ( document.body ) {
			begin();
		} else {
			document.addEventListener( 'DOMContentLoaded', begin );
		}
		window.addEventListener( 'resize', function () {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( function () {
				if ( page ) {
					page.sync();
				}
			}, 150 );
		} );
		window.setInterval( function () {
			if ( page ) {
				page.sync();
			}
		}, 60000 );
		if ( window.matchMedia ) {
			var wide = window.matchMedia( '(max-width: 781px)' );
			var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );
			var onChange = function () {
				if ( page ) {
					page.sync();
				}
			};
			if ( wide.addEventListener ) {
				wide.addEventListener( 'change', onChange );
				calm.addEventListener( 'change', onChange );
			}
		}
	}

	boot();

	if ( ! document && typeof module !== 'undefined' && module.exports ) {
		module.exports.inSeason = inSeason;
	}
}( typeof window !== 'undefined' ? window : {}, typeof document !== 'undefined' ? document : null ) );
