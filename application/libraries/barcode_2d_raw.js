const bwipjs = require(process.argv[2]);

function drawSymbol(bwip, request, width, height) {
	const polygons = [];
	let size = null;

	bwip.render({
		bcid: request.bcid,
		text: request.text,
		scale: 1,
	}, {
		setopts: function () {},
		scale: function () {},
		init: function (drawnWidth, drawnHeight) {
			size = { width: drawnWidth, height: drawnHeight };
		},
		polygon: function (points) {
			polygons.push(points);
		},
		fill: function () {},
		end: function () {},
	});

	const bitmapWidth = size ? size.width : width;
	const bitmapHeight = size ? size.height : height;
	const bytes = Buffer.alloc(bitmapWidth * bitmapHeight);

	for (let y = 0; y < bitmapHeight; y++) {
		const py = y + 0.5;

		for (let x = 0; x < bitmapWidth; x++) {
			if (covers(polygons, x + 0.5, py)) {
				bytes[y * bitmapWidth + x] = 1;
			}
		}
	}

	return {
		width: bitmapWidth,
		height: bitmapHeight,
		bytes: bytes,
	};
}

function covers(polygons, px, py) {
	let inside = false;

	for (let polygon = 0; polygon < polygons.length; polygon++) {
		const points = polygons[polygon];

		for (let index = 0, previous = points.length - 1; index < points.length; previous = index++) {
			const y1 = points[index][1];
			const y0 = points[previous][1];

			if ((y1 > py) === (y0 > py)) {
				continue;
			}

			const x1 = points[index][0];
			const x0 = points[previous][0];
			const crossing = (x0 - x1) * (py - y1) / (y0 - y1) + x1;

			if (px < crossing) {
				inside = !inside;
			}
		}
	}

	return inside;
}

let input = '';
process.stdin.setEncoding('utf8');
process.stdin.on('data', function (chunk) {
	input += chunk;
});
process.stdin.on('end', function () {
	try {
		const request = JSON.parse(input);
		const raw = bwipjs.raw({
			bcid: request.bcid,
			text: request.text,
		});
		const symbol = raw && raw[0];

		if (!symbol || !symbol.pixx || !symbol.pixy) {
			throw new Error('No barcode bitmap.');
		}

		let width = symbol.pixx;
		let height = symbol.pixy;
		let bytes = null;

		if (symbol.pixs && symbol.pixs.length === width * height) {
			bytes = Buffer.alloc(symbol.pixs.length);

			for (let index = 0; index < symbol.pixs.length; index++) {
				bytes[index] = symbol.pixs[index] ? 1 : 0;
			}
		} else {
			const drawn = drawSymbol(bwipjs, request, width, height);
			width = drawn.width;
			height = drawn.height;
			bytes = drawn.bytes;
		}

		process.stdout.write(JSON.stringify({
			ok: true,
			width: width,
			height: height,
			bits: bytes.toString('base64'),
		}));
	} catch (error) {
		process.stdout.write(JSON.stringify({
			ok: false,
			message: error && error.message ? error.message : 'Could not draw the barcode.',
		}));
	}
});
