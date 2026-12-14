<?php

require_once dirname(__DIR__).'/note.php';

$lesson = function (string $title, string $intro, array $objectives, string $body, string $summary, array $checks): array {
    return compact('title', 'intro', 'objectives', 'body', 'summary', 'checks') + ['introduction' => $intro];
};

return [
    'slug' => 'web-development',
    'project' => 'Build a small e-commerce application for a stationery shop. The public site, built with React, lists products, shows a product page, and keeps a cart in the browser. A Laravel API stores products, customers and orders in MySQL. Include register and login, server-side validation, and a short README that explains how to run the API and the storefront. This is a training project, not a live payment gateway. Do not connect a real card processor.',
    'months' => [
        ['number' => 1, 'title' => 'Web development fundamentals', 'summary' => 'How the web works, HTML, CSS, responsive layout and JavaScript in the browser.'],
        ['number' => 2, 'title' => 'Backend and database development', 'summary' => 'PHP, Laravel, MySQL and a small REST API that a frontend can call.'],
        ['number' => 3, 'title' => 'Full stack application development', 'summary' => 'React, connecting React to Laravel, account security, and the final shop project.'],
    ],
    'weeks' => [
        [
            'week' => 1, 'month' => 1,
            'title' => 'Introduction to web development',
            'description' => 'Browsers, servers, URLs and the files that make a page.',
            'lessons' => [
                $lesson(
                    'How a web page is delivered',
                    'Before you write a shop, you need a clear picture of who asks for a page and who sends it back.',
                    ['Name the parts of a URL', 'Describe one HTTP request and response', 'Explain what the browser does with HTML'],
                    lms_note(
                        'A website is a conversation between a browser and a server. You type an address, the browser sends an HTTP request, and the server answers with a status code and a body. For a normal page the body is HTML. The browser reads that HTML, then requests the CSS and JavaScript files the page mentions. Nothing on the screen is magic: every image and script is a separate response you can see in the Network panel.',
                        "- **Browser**: draws the page and runs JavaScript.\n- **Server**: stores the files or runs the program that builds the response.\n- **HTTP**: the request and response format. 200 means success, 404 means the path was not found.\n- **URL**: scheme, host, path and optional query. `https://shop.example/products?q=pen` asks the host `shop.example` for the path `/products` with a search query.",
                        "1. Create a folder named `pen-shop`.\n2. Add `index.html` with a title and one paragraph.\n3. Open the file in a browser.\n4. Open developer tools, choose Network, and reload. You should see the document request.",
                        'html',
                        "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n  <meta charset=\"utf-8\">\n  <title>Pen Shop</title>\n</head>\n<body>\n  <h1>Pen Shop</h1>\n  <p>Notebooks and ink, packed in Vadodara.</p>\n</body>\n</html>",
                        'Saving the file as `index.html.txt` makes the browser show the tags as plain text. A missing charset can also garble a name such as “Vadodara” if the file is not UTF-8.',
                        'Keep filenames lowercase and use hyphens. One HTML file per page is enough until a framework is introduced in month three.'
                    ),
                    'The browser requests a URL, the server responds, and the browser turns HTML into the page you see.',
                    [
                        ['question' => 'What does a 404 status mean?', 'answer' => 'The server could not find a resource at that path.'],
                        ['question' => 'Which part of https://shop.example/products is the path?', 'answer' => '/products'],
                    ]
                ),
                $lesson(
                    'A project folder you can explain',
                    'Industry work starts with a folder another person can open and understand.',
                    ['Separate content, style and behaviour', 'Write a README a classmate can follow', 'Use the browser console without fear'],
                    lms_note(
                        'A small site does not need a build tool yet. It does need a predictable folder. HTML holds the words and structure. CSS holds presentation. JavaScript holds behaviour. A README says how to open the project. This split matters later, when React components and Laravel controllers replace these files: the responsibilities stay the same.',
                        "- **index.html** is the page someone opens.\n- **styles.css** is linked from the head, not pasted into every paragraph.\n- **app.js** is loaded at the end of the body so the HTML exists before the script looks for it.\n- The **console** prints messages you add with `console.log`. Errors in red are clues, not a verdict on you.",
                        "1. Add `css/styles.css` and `js/app.js`.\n2. Link the stylesheet and the script from `index.html`.\n3. In the script, log the document title.\n4. Write three lines in README.md: what the folder is, how to open it, and what you will add next.",
                        'html',
                        "<link rel=\"stylesheet\" href=\"css/styles.css\">\n<script src=\"js/app.js\"></script>",
                        'A script in the head that reads an element before the body is parsed returns null. Put the script at the end of the body, or wait for DOMContentLoaded.',
                        'Commit the folder to Git once it opens in a browser. A history of small commits is easier to explain in a project review than one giant upload.'
                    ),
                    'HTML, CSS and JavaScript have different jobs. A short README makes the folder usable by someone else.',
                    [
                        ['question' => 'Why is the script often placed at the end of the body?', 'answer' => 'So the HTML elements exist before the script looks for them.'],
                    ]
                ),
            ],
        ],
        [
            'week' => 2, 'month' => 1,
            'title' => 'HTML fundamentals',
            'description' => 'Semantic pages, links, images and forms that assistive technology can use.',
            'lessons' => [
                $lesson(
                    'Semantic structure',
                    'Tags describe what something is, not only how it looks.',
                    ['Choose a heading level on purpose', 'Use main, nav and footer', 'Write links that make sense out of context'],
                    lms_note(
                        'A shop page is a document. The top-level heading names the page. Navigation is a list of links. The product area sits in `main`. Contact details sit in `footer`. Screen readers and search tools use these landmarks. A wall of `div` elements can be styled to look identical and still be harder to use.',
                        "- One `h1` per page.\n- Do not skip from `h1` to `h3` just to get a smaller font. Change size in CSS.\n- `alt` on an image describes the information, or is empty when the image is decorative.\n- Link text should say where it goes. “Notebooks” is better than “click here”.",
                        "1. Build a header with the shop name and a nav of three links: Shop, About, Contact.\n2. Add a main region with two product articles.\n3. Give each product an `h2`, a price paragraph and an image with alt text.\n4. Check the document outline in browser accessibility tools if they are available.",
                        'html',
                        "<header>\n  <p>Pen Shop</p>\n  <nav>\n    <a href=\"index.html\">Shop</a>\n    <a href=\"about.html\">About</a>\n  </nav>\n</header>\n<main>\n  <article>\n    <h2>Ruled notebook</h2>\n    <p>₹80</p>\n  </article>\n</main>",
                        'Using headings as a way to make text bold breaks the outline. Multiple `h1` elements also make it unclear which title is the page.',
                        'Write the HTML so it is readable with CSS turned off. If the order is confusing without style, the structure needs work before you decorate it.'
                    ),
                    'Semantic tags name the regions of a page. Headings, links and alt text are part of the content, not decoration.',
                    [
                        ['question' => 'When should an image have empty alt text?', 'answer' => 'When the image is decorative and adds no information.'],
                    ]
                ),
                $lesson(
                    'Forms that send useful data',
                    'A contact or checkout form is a contract: the labels say what you want, and the names say what the server will receive.',
                    ['Pair every control with a label', 'Choose an input type that matches the data', 'Explain required fields in text'],
                    lms_note(
                        'A form control without a label is a box with no instruction. The `for` attribute on a label must match the input `id`. The `name` attribute is what gets submitted. The `type` helps the browser: `email` checks a rough shape, `number` is still text from the server’s point of view, and you will validate again in PHP later. Client checks are a convenience. They are not security.',
                        "- `label` + `id` connects the words to the control.\n- `name` is the key in the submitted data.\n- `required` blocks an empty submit in the browser only.\n- Group related radios with `fieldset` and `legend`.",
                        "1. Add a contact form with name, email and message.\n2. Mark email and message required.\n3. Give the submit button a verb: “Send message”.\n4. Submit it with the HTML file open locally and notice that, without a server, the browser only shows the query string or does nothing useful. That is expected this week.",
                        'html',
                        "<form action=\"/contact\" method=\"post\">\n  <label for=\"email\">Email</label>\n  <input id=\"email\" name=\"email\" type=\"email\" required>\n  <label for=\"note\">Message</label>\n  <textarea id=\"note\" name=\"note\" required></textarea>\n  <button type=\"submit\">Send message</button>\n</form>",
                        'Placeholder text is not a label. It disappears when someone types, and it is easy to miss. A button of type `submit` inside the form is what actually sends it; a clickable div does not.',
                        'Ask only for data you will use. A training contact form needs a name, an email and a message, not a date of birth.'
                    ),
                    'Labels, names and types make a form understandable and ready for a server. Browser checks do not replace server checks.',
                    [
                        ['question' => 'Which attribute becomes the key in submitted form data?', 'answer' => 'The name attribute.'],
                    ]
                ),
            ],
        ],
        [
            'week' => 3, 'month' => 1,
            'title' => 'CSS and responsive design',
            'description' => 'The cascade, the box model, flexbox and layouts that work on a phone.',
            'lessons' => [
                $lesson(
                    'Selectors, cascade and the box model',
                    'CSS decides presentation. Specificity decides which rule wins when two rules disagree.',
                    ['Trace which rule applies to an element', 'Set margin, border and padding deliberately', 'Use a class for repeated styles'],
                    lms_note(
                        'Every element is a box. Content sits inside padding, then a border, then margin. If you set `width: 200px` and also add padding, the default `content-box` makes the element wider than 200 pixels. `box-sizing: border-box` includes padding and border in that width, which is easier to reason about. The cascade then chooses among competing declarations: later rules win when specificity is equal, and a class beats an element selector.',
                        "- Element selector: `p`.\n- Class selector: `.price`.\n- A class used for style is better than styling every `div`.\n- `margin` is outside the border. `padding` is inside.",
                        "1. Set `box-sizing: border-box` on every element with a universal selector.\n2. Give the body a font stack and a background of `#FAFBFF`.\n3. Style `.price` with colour `#14213D` and a heavier weight.\n4. Use the inspector to toggle a rule off and watch the box change.",
                        'css',
                        "* { box-sizing: border-box; }\nbody { font-family: \"Plus Jakarta Sans\", sans-serif; margin: 0; }\n.price { color: #14213D; font-weight: 700; }",
                        'Styling with `!important` to win a fight usually means the selectors are tangled. Fix the selector instead. Margins on both sides of neighbouring boxes also add together in the vertical direction, which surprises people measuring space.',
                        'Name classes for the role, such as `.product-card`, not for the colour. A colour in a class name becomes a lie the day the brand colour changes.'
                    ),
                    'Boxes have content, padding, border and margin. Specificity and order decide which declaration applies.',
                    [
                        ['question' => 'What does border-box include in the stated width?', 'answer' => 'Content, padding and border.'],
                    ]
                ),
                $lesson(
                    'Flexbox and a phone-width layout',
                    'A shop must be readable on a 375 pixel screen and on a laptop.',
                    ['Line up cards with flexbox', 'Write one media query that changes the layout', 'Keep text from overflowing'],
                    lms_note(
                        'Flexbox lays out a row or a column and can wrap. A product list is a row of cards on a wide screen and a single column on a narrow one. You do not need a framework for that. A media query asks the browser how wide the viewport is and applies extra rules. Design the narrow layout first, then add columns when there is room. That order avoids hiding content that only works on a desktop.',
                        "- `display: flex` on the parent.\n- `gap` is the space between cards.\n- `flex-wrap: wrap` lets cards drop to the next line.\n- A media query uses the viewport, not the device brand.",
                        "1. Make `.catalog` a flex container with wrap and a 16px gap.\n2. Give each card `flex: 1 1 240px` so it grows but will not shrink below a readable width.\n3. At `min-width: 800px`, increase the page padding.\n4. Resize the browser to 375 pixels and check that no control is cut off.",
                        'css',
                        ".catalog { display: flex; flex-wrap: wrap; gap: 16px; }\n.card { flex: 1 1 240px; border: 1px solid #E8EBF2; padding: 16px; }\n@media (min-width: 800px) {\n  main { padding: 32px; }\n}",
                        'Fixed pixel widths on the page itself cause horizontal scrolling on a phone. `width: 1200px` on `main` is the usual cause. Images without `max-width: 100%` do the same.',
                        'Check 375, 768 and 1280 pixel widths before you call a page done. Those are the sizes a reviewer will actually try.'
                    ),
                    'Flexbox plus one breakpoint is enough for a card list. Build the narrow layout first.',
                    [
                        ['question' => 'Which element do you set to display:flex, the card or the list?', 'answer' => 'The parent list.'],
                    ]
                ),
            ],
        ],
        [
            'week' => 4, 'month' => 1,
            'title' => 'JavaScript fundamentals',
            'description' => 'Values, functions, the DOM and a form that reacts in the browser.',
            'lessons' => [
                $lesson(
                    'Values, functions and decisions',
                    'JavaScript in the browser is the same language you will later use in React. The habits start here.',
                    ['Store a price in a number, not a string', 'Write a function that returns a value', 'Choose with if and else'],
                    lms_note(
                        'A price of eighty rupees is a number. The moment you write `"80"` it is text, and `"80" + 10` becomes the string `8010` because `+` concatenates strings. Keep numbers as numbers and format them only when you display them. A function should take an input and return an output. If it also changes the page, say so in the name, such as `renderTotal`.',
                        "- `const` for values that you will not reassign. `let` when you will.\n- A function returns a value with `return`. Without it, the result is `undefined`.\n- `===` checks value and type. Prefer it to `==`.\n- An array holds the catalogue. An object holds one product.",
                        "1. Create an array of two products, each with `name` and `price` as a number.\n2. Write `formatRupee(amount)` that returns a string such as `₹80`.\n3. Write `total(items)` that adds the prices.\n4. Log the total. Confirm it is 160 if the prices are 80 and 80, not a glued string.",
                        'javascript',
                        "const products = [\n  { name: 'Ruled notebook', price: 80 },\n  { name: 'Ink pen', price: 120 },\n];\nfunction total(items) {\n  return items.reduce((sum, item) => sum + item.price, 0);\n}\nconsole.log(total(products));",
                        'Starting the reduce sum at `""` turns the total into a string. Starting at `0` keeps it a number. Another trap is forgetting `return` inside the arrow when you add curly braces.',
                        'Name functions with verbs. Keep each function short enough that you can explain it in one sentence during a review.'
                    ),
                    'Numbers stay numbers until you format them. Functions return values you can test in the console.',
                    [
                        ['question' => 'What is "80" + 10 in JavaScript?', 'answer' => 'The string 8010.'],
                    ]
                ),
                $lesson(
                    'The DOM and a working cart count',
                    'The document is a tree. JavaScript can read it and change it after the page has loaded.',
                    ['Find an element without guessing', 'Listen for a click', 'Update text from data, not from a copied string'],
                    lms_note(
                        'The DOM is the live tree of the page. `document.querySelector` finds one element. If it returns null, your selector does not match, or the script ran too early. An event listener waits for a click instead of running immediately. When the catalogue changes, update one array and render from that array. Do not keep a second copy of the count in a sentence you edit by hand.',
                        "- `querySelector` uses a CSS selector.\n- `textContent` sets text. Do not use `innerHTML` for a product name a user typed. That name could contain a tag.\n- `addEventListener('click', handler)` registers the function. It does not call it yet.\n- `preventDefault` on a form submit stops the browser from navigating away while you handle the data yourself.",
                        "1. Add a button “Add notebook” and a paragraph with id `count`.\n2. Keep `let items = 0`.\n3. On click, add 1 and set the paragraph to `Items: \${items}`.\n4. Click twice and confirm the paragraph says 2.",
                        'javascript',
                        "const button = document.querySelector('#add');\nconst count = document.querySelector('#count');\nlet items = 0;\nbutton.addEventListener('click', () => {\n  items += 1;\n  count.textContent = `Items: \${items}`;\n});",
                        'Calling the handler immediately, `addEventListener("click", handler())`, runs it once and passes `undefined` as the listener. Leave the parentheses off. Updating `innerHTML` with a product name also opens the page to HTML injection.',
                        'Keep the list of cart items in one array. Render the count from `items.length`. One source of data is easier to debug than a number you increment in three places.'
                    ),
                    'Find elements, listen for events, and render the page from one piece of data.',
                    [
                        ['question' => 'Why avoid innerHTML for a name the user typed?', 'answer' => 'The name could contain HTML that the browser would run as markup.'],
                    ]
                ),
            ],
        ],
        [
            'week' => 5, 'month' => 2,
            'title' => 'PHP fundamentals',
            'description' => 'PHP syntax, arrays, functions and checking a form on the server.',
            'lessons' => [
                $lesson(
                    'PHP values and functions',
                    'PHP runs on the server. The browser receives only the output you send.',
                    ['Write a function that returns a total', 'Use an associative array for a product', 'Tell a syntax error from a logic error'],
                    lms_note(
                        'PHP builds the response before the browser sees it. If you `echo` a price, that text becomes part of the HTML. Variables start with `$`. An associative array is the right shape for a product: a name and a price together. Functions should `return` a value so you can test them without printing. A missing semicolon is a syntax error. A total that is too high is a logic error, and the page will still load.',
                        "- Strings use quotes. Numbers do not.\n- `\$product['price']` reads one key.\n- `foreach` walks a list.\n- `<?php` starts a block. In a pure PHP file you can omit the closing tag.",
                        "1. Create `total.php`.\n2. Store two products in an array.\n3. Write `function total(array \$items): int` that adds prices.\n4. Run `php total.php` and print the result. Do not open it as a file URL yet.",
                        'php',
                        "<?php\nfunction total(array \$items): int {\n    \$sum = 0;\n    foreach (\$items as \$item) {\n        \$sum += \$item['price'];\n    }\n    return \$sum;\n}\n\$products = [\n    ['name' => 'Notebook', 'price' => 80],\n    ['name' => 'Pen', 'price' => 120],\n];\necho total(\$products);",
                        'Using `echo` inside the function and also returning a value prints the number twice when the caller prints the return value. Forgetting the `$` on a variable is a notice or an error, depending on the version.',
                        'Type the return value when you know it. `int` for paise or whole rupees makes a string slip harder to miss.'
                    ),
                    'PHP prepares the response on the server. Functions return data; echo is only for the final output.',
                    [
                        ['question' => 'Where does PHP run, in the browser or on the server?', 'answer' => 'On the server.'],
                    ]
                ),
                $lesson(
                    'Validate a form on the server',
                    'Anything in a request can be missing or hostile. Check it before you use it.',
                    ['Read POST fields safely', 'Reject an empty message with a sentence', 'Escape text before you place it in HTML'],
                    lms_note(
                        'When a form uses `method="post"`, PHP places the fields in `$_POST`. Those values are strings, even if the person typed a number. Trim them, check they are not empty, and check the email with `filter_var`. If you print a message back into the page, pass it through `htmlspecialchars`. Otherwise a message containing a tag is treated as HTML. This is the same rule you met with `innerHTML`, now on the server.',
                        "- `\$\_POST['email']` may be absent. Use `\$\_POST['email'] ?? ''`.\n- `trim` removes accidental spaces.\n- `htmlspecialchars` encodes `<` and `>`.\n- Show the error next to the form. Do not only log it.",
                        "1. Create a form that posts to `contact.php`.\n2. If the message is empty, set `\$error`.\n3. If it is present, show a confirmation that includes the escaped email.\n4. Try a message of `<b>hello</b>` and confirm you see the characters, not bold text.",
                        'php',
                        "<?php\n\$email = trim(\$_POST['email'] ?? '');\n\$note = trim(\$_POST['note'] ?? '');\n\$error = '';\nif (\$note === '') {\n    \$error = 'Write a message before sending.';\n} elseif (!filter_var(\$email, FILTER_VALIDATE_EMAIL)) {\n    \$error = 'Enter an email address.';\n}\n\$safeEmail = htmlspecialchars(\$email, ENT_QUOTES, 'UTF-8');",
                        'Trusting `$_POST` and writing it straight into HTML is how a stored or reflected script appears on the page. Checking only in JavaScript is not enough, because the request can be sent without your form.',
                        'Validate every field you will store. Return a specific sentence for each failure so the student, and later the customer, knows what to fix.'
                    ),
                    'Server-side checks and escaping are required. The browser check is only a convenience.',
                    [
                        ['question' => 'Which function encodes < before you put text into HTML?', 'answer' => 'htmlspecialchars'],
                    ]
                ),
            ],
        ],
        [
            'week' => 6, 'month' => 2,
            'title' => 'Laravel framework',
            'description' => 'Routes, controllers, validation and Eloquent models.',
            'lessons' => [
                $lesson(
                    'A route and a controller',
                    'Laravel turns a URL into a method you can test.',
                    ['Define a GET route', 'Return JSON from a controller', 'Keep the route file thin'],
                    lms_note(
                        'A route is a map from a method and a path to code. `GET /api/products` should list products. The closure in the route file is fine for a first look, and a controller method is better once the action grows. Returning an array from a controller makes Laravel send JSON, including the right content type. That is what a React storefront will fetch in month three.',
                        "- `routes/api.php` is prefixed with `/api`.\n- A controller method receives a `Request` when it needs input.\n- Returning `['data' => \$products]` becomes JSON.\n- Status 200 is the default for a successful `return`.",
                        "1. Create a Laravel project or open the one in this internship environment if you already have it for study.\n2. Add a controller method `index` that returns two sample products.\n3. Point `GET /api/products` at that method.\n4. Open the URL in the browser or with curl and confirm you see JSON, not an HTML error page.",
                        'php',
                        "Route::get('/products', [ProductController::class, 'index']);\n\npublic function index()\n{\n    return ['data' => [\n        ['name' => 'Ruled notebook', 'price' => 80],\n    ]];\n}",
                        'Putting database queries in the route file becomes unreadable by week eight. A 500 error page that shows the stack trace is useful locally and unsafe in production. This training API should not display secrets in an error page.',
                        'One action per method. `index` lists, `store` creates, `show` reads one record. Those names match the way the final project will be reviewed.'
                    ),
                    'Routes map a URL to a controller. Returning an array sends JSON to the frontend.',
                    [
                        ['question' => 'What does a Laravel controller return when you return a PHP array?', 'answer' => 'A JSON response.'],
                    ]
                ),
                $lesson(
                    'Eloquent and a products table',
                    'A model is a class that reads and writes one table.',
                    ['Describe a table with a migration', 'Read rows with a model', 'Avoid writing SQL as a string you glue together'],
                    lms_note(
                        'A migration is versioned structure. The products table needs an id, a name, a price in rupees as an integer, a short description, and timestamps. The model `Product` assumes the table `products`. `Product::query()->orderBy("name")->get()` returns a collection. You will add validation in the API week so a blank name never reaches this table. Eloquent binds parameters for you. Do not build a query by concatenating a search string.',
                        "- Migration `up` creates the table. `down` drops it.\n- A model class extends `Model`.\n- `fillable` lists fields a request is allowed to set.\n- Price as an integer of rupees avoids binary floating point for this shop. Paise can wait.",
                        "1. Create a migration for `products` with `name`, `price` and `description`.\n2. Run the migration against your local database, never against a database you were told to leave alone.\n3. Create two products in a seeder or tinker on your own machine.\n4. Return `Product::query()->get()` from the controller and confirm both rows appear.",
                        'php',
                        "Schema::create('products', function (Blueprint \$table) {\n    \$table->id();\n    \$table->string('name');\n    \$table->unsignedInteger('price');\n    \$table->text('description');\n    \$table->timestamps();\n});",
                        'Running `migrate:fresh` deletes every table. Do not use it on a database that already holds students, payments or certificates. Create a new migration instead.',
                        'Keep `fillable` short. If `is_admin` is fillable, a request can try to set it. The shop product does not need that column.'
                    ),
                    'Migrations describe tables. Eloquent reads them without glued-together SQL. Never wipe a shared database to “start clean”.',
                    [
                        ['question' => 'What command should you avoid on a database that already has student records?', 'answer' => 'migrate:fresh'],
                    ]
                ),
            ],
        ],
        [
            'week' => 7, 'month' => 2,
            'title' => 'MySQL database',
            'description' => 'Tables, keys, filters and joins for orders.',
            'lessons' => [
                $lesson(
                    'Tables, keys and a filtered list',
                    'The shop needs products and, later, orders that point at a customer.',
                    ['Choose a primary key', 'Filter with WHERE', 'Sort with ORDER BY'],
                    lms_note(
                        'A primary key identifies one row. An auto-increment integer is a good default. A product name is a poor primary key because two notebooks can share a name and a name can change. `SELECT` chooses columns, `FROM` chooses the table, `WHERE` filters, and `ORDER BY` sorts. `SELECT *` is convenient while you explore and noisy in an API, where you should return the fields the screen needs.',
                        "- Primary key: unique and stable.\n- `WHERE price <= 100` keeps affordable products.\n- Comparison of text is case rules depend on the collation. Do not assume.\n- `LIMIT` protects you from dumping a huge table into a page.",
                        "1. Write a query that lists product names and prices under ₹150, cheapest first.\n2. Run it in your local MySQL client.\n3. Add a product that costs ₹400 and confirm it is absent.\n4. Write the same filter later in Eloquent as `where('price', '<=', 150)`.",
                        'sql',
                        "SELECT name, price\nFROM products\nWHERE price <= 150\nORDER BY price ASC;",
                        'Forgetting `WHERE` and running `DELETE FROM products` removes every product. In training, write `SELECT` first and only then a `DELETE` that uses the same condition and a primary key.',
                        'Look at the rows your condition returns before you update them. A filter you can explain in a sentence is a filter you can defend in a review.'
                    ),
                    'Primary keys identify rows. WHERE and ORDER BY shape the list a customer actually sees.',
                    [
                        ['question' => 'Why is the product name a weak primary key?', 'answer' => 'Names can repeat and they can change.'],
                    ]
                ),
                $lesson(
                    'Orders that point at products',
                    'An order line stores a product id, not a copied name that will go stale.',
                    ['Add a foreign key', 'Join orders to products', 'Explain what happens if a product is removed'],
                    lms_note(
                        'An order belongs to a customer and contains lines. Each line stores `product_id` and `quantity`. The product’s current name comes from a join. If you copy the name into the line, a later rename of the product does not change the historical order, which can be what you want for a receipt. For this training shop, store the id and the price at purchase, because a price change should not rewrite last week’s order.',
                        "- `orders.user_id` points at `users.id`.\n- `order_items.product_id` points at `products.id`.\n- `JOIN` matches those keys.\n- `ON DELETE` must be a decision: restrict a delete while orders exist, or keep the historical price on the line.",
                        "1. Sketch three tables: users, products, order_items.\n2. Mark the foreign keys.\n3. Write a join that lists item quantity and product name for one order id.\n4. Explain, in two sentences, why the line should store the price paid.",
                        'sql',
                        "SELECT products.name, order_items.quantity, order_items.price\nFROM order_items\nJOIN products ON products.id = order_items.product_id\nWHERE order_items.order_id = 15;",
                        'A join without the `ON` clause, or a join on the wrong column, multiplies rows. If you suddenly see hundreds of lines for one order, look at the condition before you blame the data.',
                        'Store the price that was charged on the order line. The product table may change tomorrow. The receipt should not.'
                    ),
                    'Foreign keys connect orders to products. Store the price that was charged so later edits do not rewrite history.',
                    [
                        ['question' => 'Why store the price on the order line as well as on the product?', 'answer' => 'A later product price change should not change what the customer was charged.'],
                    ]
                ),
            ],
        ],
        [
            'week' => 8, 'month' => 2,
            'title' => 'REST API development',
            'description' => 'Resources, status codes, validation and a boundary between public and private data.',
            'lessons' => [
                $lesson(
                    'Resources and status codes',
                    'A REST API is a set of nouns and verbs, not a pile of unrelated URLs.',
                    ['Map list, create and show to HTTP methods', 'Pick a status code on purpose', 'Wrap a list in a data key'],
                    lms_note(
                        'Use nouns for resources. `GET /api/products` lists. `POST /api/products` creates. `GET /api/products/4` shows one. `404` means that id does not exist. `422` means the JSON was understood and rejected because a field is invalid. `401` means the caller is not logged in. `403` means they are logged in and still not allowed. Mixing these up makes the React app show the wrong message.',
                        "- GET reads. POST creates.\n- 201 is appropriate when a record is created.\n- A list response in this hub uses `{ data: [...] }` so the client always looks in the same place.\n- Do not return password hashes, tokens or server paths.",
                        "1. Implement index and show for products.\n2. Show should use `Product::find` and return 404 when the id is missing. Laravel’s `findOrFail` does this.\n3. Call a missing id and read the status in the network panel.\n4. Confirm the JSON has no database password or stack trace.",
                        'php',
                        "public function show(Product \$product)\n{\n    return ['data' => \$product->only(['id', 'name', 'price', 'description'])];\n}",
                        'Returning the whole model can leak columns you add later, such as a cost price. Select the public fields. Using 200 with `{ error: "missing" }` forces every client to invent its own rule.',
                        'Document the three URLs in the README: list, show and create. A reviewer should be able to try them without reading the controller.'
                    ),
                    'Resources have predictable URLs. Status codes tell the client what happened, and the JSON stays limited to public fields.',
                    [
                        ['question' => 'Which status fits a validation failure?', 'answer' => '422'],
                    ]
                ),
                $lesson(
                    'Validation before a write',
                    'Creating a product is allowed only when the body matches the rules.',
                    ['Write rules for name and price', 'Return the first error in a shape the form can show', 'Ignore fields you did not ask for'],
                    lms_note(
                        'A create endpoint accepts JSON. Validate `name` as a required string with a maximum length, and `price` as a required integer between 1 and 100000. If validation fails, Laravel throws a 422 response with an `errors` object. The React form in month three will read that object. Mass assignment stays safe if the controller passes only validated data into `Product::create`.',
                        "- `\$request->validate([...])` stops the method on failure.\n- Rules live next to the action or in a form request.\n- Integer price rejects `\"eighty\"`.\n- Optional description can be `nullable`.",
                        "1. Add `store` on the product controller.\n2. Validate name and price.\n3. Create the row from `\$request->validated()` if you use a form request, or from the validated array.\n4. Send an empty body and confirm the status is 422 and the product count did not change.",
                        'php',
                        "\$data = \$request->validate([\n    'name' => ['required', 'string', 'max:120'],\n    'price' => ['required', 'integer', 'min:1', 'max:100000'],\n    'description' => ['nullable', 'string', 'max:1000'],\n]);\n\$product = Product::create(\$data);\nreturn response()->json(['data' => \$product], 201);",
                        'Creating the model from `$request->all()` writes any extra field that is fillable. A client can send fields you did not show in the form. Validated data is the allow-list.',
                        'Test the failure on purpose. A create button that only ever sends perfect data has not been tested.'
                    ),
                    'Validate, then create from the validated array, and answer 201. A bad body is 422 and writes nothing.',
                    [
                        ['question' => 'Why pass validated data instead of the whole request?', 'answer' => 'So only the fields you allowed can be written.'],
                    ]
                ),
            ],
        ],
        [
            'week' => 9, 'month' => 3,
            'title' => 'React fundamentals',
            'description' => 'Components, props, state and lists.',
            'lessons' => [
                $lesson(
                    'Components and props',
                    'A React page is a tree of functions that return elements.',
                    ['Split a card out of a page', 'Pass a product in as a prop', 'Keep the component free of copied markup'],
                    lms_note(
                        'A component is a function whose name starts with a capital letter. It returns elements. Props are the arguments. `ProductCard` should not fetch data and also invent the product. The parent passes `{ name, price }`. That split is the same idea as a PHP function that receives an array: the caller owns the data. JSX looks like HTML and is not HTML. `class` becomes `className`.',
                        "- Props are read-only inside the child.\n- A list needs a stable `key`, usually the product id.\n- Conditional rendering uses `&&` or a ternary, not a copied second component.\n- Keep one component per file once the page grows past a single card.",
                        "1. Create `ProductCard` that receives `name` and `price`.\n2. Render two cards from an array using `map`.\n3. Give each card `key={product.id}`.\n4. Change a price in the array and confirm only the data changed, not a second copy in the card.",
                        'jsx',
                        "function ProductCard({ name, price }) {\n  return (\n    <article className=\"card\">\n      <h2>{name}</h2>\n      <p>₹{price}</p>\n    </article>\n  );\n}",
                        'Using the array index as a key makes the wrong card keep state when the list is sorted or filtered. A missing key also produces a console warning you should treat as a defect, not a suggestion.',
                        'If a component needs more than a handful of props that are really one product, pass the product object. Do not flatten ten fields that always travel together.'
                    ),
                    'Components receive data through props and render it. Keys identify list items.',
                    [
                        ['question' => 'Why is a product id a better list key than the array index?', 'answer' => 'The id stays with the product when the list is reordered.'],
                    ]
                ),
                $lesson(
                    'State and a cart',
                    'State is data that can change after the page has rendered.',
                    ['Add an item without mutating the old array', 'Derive the item count from state', 'Disable a button when the cart is empty'],
                    lms_note(
                        'Use `useState` for the cart. When someone adds a product, create a new array. Do not `push` onto the existing one and expect React to notice: it compares the reference. The count is `cart.length`. Do not store the count in a second state variable that you can forget to update. A derived value cannot drift.',
                        "- `const [cart, setCart] = useState([])`.\n- Update with `setCart([...cart, product])` or a functional update.\n- The empty cart is a real screen, not an error.\n- Event handlers are passed as `onClick={add}`, not `onClick={add()}`.",
                        "1. Store the cart in state.\n2. Add a button on each card that appends that product.\n3. Show “Cart is empty” when the length is 0, otherwise show the count and the total.\n4. Add the same product twice and decide, in a sentence, whether you store two lines or increase a quantity. Either rule is acceptable if the total matches it.",
                        'jsx',
                        "function add(product) {\n  setCart((current) => [...current, product]);\n}\nconst total = cart.reduce((sum, item) => sum + item.price, 0);",
                        'Calling `setCart(cart.push(product))` both mutates the array and sets state to a number, because `push` returns the new length. The list then crashes. Spread into a new array instead.',
                        'Derive totals during render. Store the cart lines only. The total is a calculation, not a second source of truth.'
                    ),
                    'Replace state with a new value. Calculate the total from the cart instead of storing it separately.',
                    [
                        ['question' => 'What does array.push return, and why does that matter for setState?', 'answer' => 'It returns the new length, so setState would store a number instead of the array.'],
                    ]
                ),
            ],
        ],
        [
            'week' => 10, 'month' => 3,
            'title' => 'React and Laravel integration',
            'description' => 'Load products from the API and submit an order.',
            'lessons' => [
                $lesson(
                    'Load the catalogue',
                    'The list on the screen should come from the API, not from a hardcoded array you forget to update.',
                    ['Fetch on mount', 'Show a loading and an error state', 'Render from the response data key'],
                    lms_note(
                        'Call the API from `useEffect` when the catalogue page mounts. Store three pieces of state: the products, a loading flag, and an error message. If the response is not ok, read the status and show a sentence. Do not leave the student looking at a blank page. The Internship Hub’s own API uses a `data` key. Your training API should do the same so the fetch code stays obvious.',
                        "- `fetch` returns a promise of the response, not the JSON.\n- Call `response.json()` after checking `response.ok`.\n- An empty array is a successful response. Show “No products yet”.\n- Do not commit the API token into the repository.",
                        "1. Point `fetch` at your local `/api/products`.\n2. Set loading true before the call and false in `finally`.\n3. Map `data` into `ProductCard`.\n4. Stop the API and confirm the error sentence appears.",
                        'jsx',
                        "useEffect(() => {\n  let ignore = false;\n  fetch('/api/products')\n    .then((response) => {\n      if (!response.ok) throw new Error('Could not load products');\n      return response.json();\n    })\n    .then((body) => { if (!ignore) setProducts(body.data); })\n    .catch((error) => { if (!ignore) setError(error.message); });\n  return () => { ignore = true; };\n}, []);",
                        'Setting state after the component has unmounted, or after a newer request has started, shows stale products. The `ignore` flag in the cleanup is a small way to drop an old response.',
                        'Handle loading, empty, error and success as four different views. A reviewer will try all four.'
                    ),
                    'Fetch when the page mounts, branch on the status, and render the data key. Show loading and errors.',
                    [
                        ['question' => 'Why check response.ok before reading JSON?', 'answer' => 'A 404 or 500 can still have a body, and it is not a product list.'],
                    ]
                ),
                $lesson(
                    'Submit an order',
                    'The cart becomes a POST body. The server decides whether it is valid.',
                    ['Send JSON with the right header', 'Show a 422 message from the API', 'Clear the cart only after success'],
                    lms_note(
                        'Post `{ items: [{ product_id, quantity }] }` to `/api/orders`. Set `Content-Type` to `application/json` and `Accept` to `application/json` so Laravel returns JSON errors instead of a redirect page. If the status is 422, show the message. Clear the cart only when the status is 201. Clearing it first hides the order when the request fails, and the customer cannot retry without adding every item again.',
                        "- `JSON.stringify` builds the body.\n- Quantity must be an integer greater than zero. The server checks this again.\n- 201 means the order exists.\n- Show the new order id from the response so the student can prove it in the review.",
                        "1. Add a checkout button that is disabled when the cart is empty.\n2. POST the items.\n3. On 422, show the API message.\n4. On 201, show the order id and empty the cart.",
                        'jsx',
                        "const response = await fetch('/api/orders', {\n  method: 'POST',\n  headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },\n  body: JSON.stringify({ items }),\n});\nif (response.status === 422) {\n  const body = await response.json();\n  setError(body.message);\n  return;\n}",
                        'Sending the price from the browser and trusting it lets a modified request set a price of 1. The server should read the price from the products table for those product ids.',
                        'The client sends ids and quantities. The server looks up the price. That rule belongs in the README of the final project.'
                    ),
                    'Post the cart as JSON, trust the server’s status, and clear the cart only after a 201. Prices are looked up on the server.',
                    [
                        ['question' => 'Why must the server look up the price?', 'answer' => 'The browser can send any number, so the price in the request is not evidence.'],
                    ]
                ),
            ],
        ],
        [
            'week' => 11, 'month' => 3,
            'title' => 'Authentication and application security',
            'description' => 'Accounts, hashed passwords, and the checks that keep one customer out of another order.',
            'lessons' => [
                $lesson(
                    'Accounts without storing the password',
                    'You store a hash. You never store the password, and you never write a lesson that tells someone to.',
                    ['Hash a password with the framework', 'Reject a short password', 'Explain the difference between 401 and 403'],
                    lms_note(
                        'Laravel’s `Hash::make` stores a one-way hash. Login checks the typed password against that hash. You cannot read the password back, including in a support email. Registration validates a minimum length and a confirmation field. After login, the API issues a token or a session cookie. This internship’s own hub uses a token. Your shop can use Laravel Sanctum’s documented login flow. Do not invent a second password column “for recovery”.',
                        "- 401: not authenticated.\n- 403: authenticated, not allowed.\n- The hash is not encryption. Encryption could be reversed with a key. A password hash is not meant to be reversed.\n- Never log the password or the token.",
                        "1. Add a users migration if the framework has not already.\n2. Validate name, email and password on register.\n3. Store `Hash::make(\$password)`.\n4. Log in with the wrong password and confirm the status is 401 and the hash did not change.",
                        'php',
                        "\$data = \$request->validate([\n    'email' => ['required', 'email'],\n    'password' => ['required', 'string', 'min:8'],\n]);\n\$user = User::create([\n    'email' => \$data['email'],\n    'password' => Hash::make(\$data['password']),\n]);",
                        'Comparing the typed password to a column with `===` only works if you stored the password itself. That is a defect. Also, returning “this email exists” and “this password is wrong” as different public errors helps someone probe accounts. A single “those credentials do not match” is enough for this shop.',
                        'Use the framework’s hasher. Do not write your own. A training project is still a place where a real email address might be typed, so treat it as private.'
                    ),
                    'Store a hash, validate the password, and use 401 when the caller is not logged in.',
                    [
                        ['question' => 'What do you store instead of the password?', 'answer' => 'A one-way hash produced by the framework.'],
                    ]
                ),
                $lesson(
                    'Keep one customer out of another order',
                    'Login is not enough. Every order request must check who owns the row.',
                    ['Scope a query to the logged-in user', 'Reject a forged product price', 'Escape output and validate input as a pair'],
                    lms_note(
                        'After login, `GET /api/orders/15` must load the order and compare `user_id` with the authenticated user. If it does not match, return 403. Hiding the button in React is not the control. The same request can be sent without the button. When you create the order, ignore any price in the JSON and copy the price from the products table inside a database transaction so the lines and the order succeed or fail together.',
                        "- Authenticate first, then authorise.\n- A query `where('user_id', auth()->id())` is the usual scope.\n- A transaction wraps the order and its lines.\n- XSS is stopped by escaping. CSRF matters for cookie sessions. A token in an `Authorization` header is not sent automatically by a foreign page.",
                        "1. Write `show` so another user’s order id returns 403.\n2. Create an order with two lines inside `DB::transaction`.\n3. Read the price from `Product`, not from the request.\n4. Describe this check in the project README under “Access”.",
                        'php',
                        "\$order = Order::findOrFail(\$id);\nabort_unless(\$order->user_id === \$request->user()->id, 403);\nDB::transaction(function () use (\$request) {\n    \$order = Order::create(['user_id' => \$request->user()->id]);\n    foreach (\$request->validated()['items'] as \$item) {\n        \$product = Product::findOrFail(\$item['product_id']);\n        \$order->items()->create([\n            'product_id' => \$product->id,\n            'quantity' => \$item['quantity'],\n            'price' => \$product->price,\n        ]);\n    }\n});",
                        'Checking the user id only in the React router still leaves the API open. Skipping the transaction can save an order without its lines if the second insert fails.',
                        'For every new endpoint, write down who is allowed to call it. If the answer is “anyone”, make sure it returns only public product fields.'
                    ),
                    'Authorise on the server for every order. Take the price from the database, and save the order and its lines in one transaction.',
                    [
                        ['question' => 'If a logged-in student opens another student’s order, which status should the API return?', 'answer' => '403'],
                    ]
                ),
            ],
        ],
        [
            'week' => 12, 'month' => 3,
            'title' => 'Final project and deployment',
            'description' => 'Plan the shop, finish the README, and run it on your machine for review.',
            'lessons' => [
                $lesson(
                    'Plan the shop before you add screens',
                    'A final project is a set of decisions you can point at, not a folder of experiments.',
                    ['List the screens and the API routes', 'Name the tables', 'Cut features that do not fit three months'],
                    lms_note(
                        'Write a one-page plan. Screens: catalogue, product, cart, login, order confirmation. API: products index and show, register, login, order create and show. Tables: users, products, orders, order_items. Out of scope: card payments, email marketing, and an admin theme. Cutting scope is part of the work. A small shop that creates an order correctly will pass. A large shop that only has pictures of buttons will not.',
                        "- One sentence per screen saying what the user can finish there.\n- One row per route: method, path, who may call it.\n- Sample products can be seeded. The order must be created by the app.\n- The plan goes in the repository as `PLAN.md` or at the top of the README.",
                        "1. Draft the screen list and the route list.\n2. Mark which routes require login.\n3. Remove anything you cannot demonstrate.\n4. Share the plan with yourself a day later and delete a feature if the list feels crowded.",
                        'markdown',
                        "## Routes\n- GET /api/products — public\n- POST /api/orders — customer\n- GET /api/orders/{id} — that customer only",
                        'Starting with the visual theme and inventing the data later produces fields nobody validates. Another trap is promising online payment. This project does not take real cards.',
                        'If a feature is not in the plan, it is not in the review. Add it only after the order flow works.'
                    ),
                    'Write the screens, routes and tables first. Leave payments and extra portals out of this project.',
                    [
                        ['question' => 'Who is allowed to open GET /api/orders/{id}?', 'answer' => 'The customer who owns that order.'],
                    ]
                ),
                $lesson(
                    'A README and a local run',
                    'The reviewer will follow your README, not your memory.',
                    ['Document the two install commands', 'Seed products without destroying an existing database', 'Record what you would improve next'],
                    lms_note(
                        'The README needs the PHP and Node versions you used, how to copy `.env.example`, how to migrate, how to seed products, and how to start the API and the React app. Say which URL is the storefront. Add a “Known limits” section: no card payment, passwords hashed, orders scoped to the user. Deployment for this internship means another person can run it locally from the README. A hosted URL is welcome and not required if the local steps work.',
                        "- `.env` stays uncommitted. `.env.example` lists the keys without secrets.\n- Seed sample products in a seeder you can run more than once without duplicating blindly, or document that it is for an empty table.\n- Screenshots of the cart and the order confirmation help the review.\n- Write what you would fix next, in three lines. That shows judgement.",
                        "1. Ask a classmate to follow the README on a clean checkout, or follow it yourself in a new folder.\n2. Fix every step they could not complete.\n3. Confirm a second user cannot open the first user’s order.\n4. Submit the repository URL, a live URL if you have one, and the README as the project.",
                        'markdown',
                        "## Run locally\n1. cp .env.example .env\n2. php artisan migrate\n3. php artisan db:seed\n4. php artisan serve\n5. npm install && npm run dev",
                        'Committing `.env` publishes the database password. Documenting `migrate:fresh` as the setup step will erase a shared database. Say `migrate` only.',
                        'The README is part of the product. A shop that runs only on your laptop, with steps you cannot write down, is not finished.'
                    ),
                    'Write setup steps another person can follow, keep secrets out of git, and state the limits of the shop.',
                    [
                        ['question' => 'Which file must stay out of git?', 'answer' => 'The .env file that holds secrets.'],
                    ]
                ),
            ],
        ],
    ],
    'assignments' => [
        [
            'month' => 1, 'week' => 4,
            'title' => 'Month 1 · Responsive catalogue page',
            'objective' => 'Publish a static catalogue that is understandable without a framework.',
            'description' => 'Build a three-page static site for a stationery shop: home, catalogue and contact. Use semantic HTML, one stylesheet and a small script that counts items added from the catalogue. No React and no build step.',
            'instructions' => 'Include at least four products with names and prices in rupees. The catalogue must be readable at 375 pixels wide and at 1280 pixels wide. The contact form needs labels, types and a script that checks for an empty message and shows a sentence. Server-side handling is not required this month.',
            'requirements' => 'Semantic regions, one h1 per page, alt text, a flex or grid catalogue, one media query, and a cart count stored in a variable.',
            'expected_output' => 'A repository with the pages, the stylesheet, the script and a README that says how to open the site. A screenshot of the narrow layout.',
            'guidelines' => 'Submit the GitHub URL and a ZIP of the folder. PDF or DOCX is only for the README if you cannot push to GitHub. Describe what you built in the text box.',
            'criteria' => 'Structure, responsive layout, form labels, and a working count. Visual polish is secondary to markup you can explain.',
            'marks' => 100,
        ],
        [
            'month' => 2, 'week' => 8,
            'title' => 'Month 2 · Product API',
            'objective' => 'Expose products from MySQL through a Laravel API that rejects bad input.',
            'description' => 'Build a Laravel API with a products table and endpoints to list, show and create products. Prices are integers. Create validates name and price.',
            'instructions' => 'Migrate a fresh local database of your own. Seed at least four products. Document the three routes and one example of a 422 response in the README. Do not add card payment.',
            'requirements' => 'Migration, model, list, show, create, validation, and a seeder. Show returns 404 for a missing id.',
            'expected_output' => 'A repository that runs with the README steps and returns JSON. Include a sample response for the list.',
            'guidelines' => 'Submit the GitHub URL. If the API is running, add the live base URL. Attach a ZIP only when the repository is private and you have also added the reviewer.',
            'criteria' => 'Correct status codes, validation, and no secret in the repository. Extra endpoints are not extra marks if list and create are wrong.',
            'marks' => 100,
        ],
        [
            'month' => 3, 'week' => 12,
            'title' => 'Month 3 · Storefront checkpoint',
            'objective' => 'Connect a React catalogue to your API before the final project review.',
            'description' => 'The React app loads products from your API, keeps a cart, and posts an order. This checkpoint can be the same repository as the final project if the order flow already works.',
            'instructions' => 'Show loading and error states. The server must price the order. A customer who is not the owner receives 403 on the order. Write those two rules in the README.',
            'requirements' => 'Fetch on load, cart state, POST order, server-side price, owner check.',
            'expected_output' => 'README steps, repository URL, and a note of the order id you created while testing.',
            'guidelines' => 'Submit GitHub and, if you have it, the storefront URL. Explain the owner check in the description.',
            'criteria' => 'The order survives a refresh of the database viewer, the price does not come from the browser, and the README matches the code.',
            'marks' => 100,
        ],
    ],
    'assessments' => [
        [
            'month' => 1,
            'title' => 'Month 1 knowledge check',
            'passing' => 60,
            'questions' => [
                ['type' => 'mcq', 'prompt' => 'Which status means the path was not found?', 'options' => ['200', '201', '404', '422'], 'answer' => '404', 'explanation' => '404 is the not-found status. 422 is a validation failure.', 'marks' => 1],
                ['type' => 'mcq', 'prompt' => 'What does border-box include in the width?', 'options' => ['Content only', 'Content and margin', 'Content, padding and border', 'Margin only'], 'answer' => 'Content, padding and border', 'explanation' => 'Margin stays outside the box.', 'marks' => 1],
                ['type' => 'mcq', 'prompt' => 'What is the result of the JavaScript expression "80" + 10?', 'options' => ['90', '8010', 'NaN', 'undefined'], 'answer' => '8010', 'explanation' => 'The number is coerced to a string and concatenated.', 'marks' => 1],
                ['type' => 'short', 'prompt' => 'Name the attribute that connects a label to an input.', 'answer' => 'for||htmlFor', 'explanation' => 'The label’s for attribute matches the input id. In React the prop is htmlFor.', 'marks' => 2],
                ['type' => 'practical', 'prompt' => 'In two or three sentences, explain why a decorative image can have empty alt text and a product photo should not.', 'answer' => 'decorative||product', 'explanation' => 'Empty alt hides decoration from assistive technology. A product photo carries information and needs a description.', 'marks' => 2],
            ],
        ],
        [
            'month' => 2,
            'title' => 'Month 2 knowledge check',
            'passing' => 60,
            'questions' => [
                ['type' => 'mcq', 'prompt' => 'Where does PHP run?', 'options' => ['In the browser', 'On the server', 'Inside CSS', 'Only in MySQL'], 'answer' => 'On the server', 'explanation' => 'The browser receives the output, not the PHP source, when the server is configured to run it.', 'marks' => 1],
                ['type' => 'mcq', 'prompt' => 'Which status should a failed validation return?', 'options' => ['200', '201', '404', '422'], 'answer' => '422', 'explanation' => 'The request was understood and the fields were rejected.', 'marks' => 1],
                ['type' => 'mcq', 'prompt' => 'Why store the charged price on an order line?', 'options' => ['To skip the products table', 'So a later price change does not rewrite the receipt', 'Because joins are impossible', 'To avoid a primary key'], 'answer' => 'So a later price change does not rewrite the receipt', 'explanation' => 'The product price can change. The receipt should keep the price that was charged.', 'marks' => 1],
                ['type' => 'short', 'prompt' => 'Which PHP function encodes < and > before text is placed in HTML?', 'answer' => 'htmlspecialchars', 'explanation' => 'htmlspecialchars encodes characters that would otherwise be treated as markup.', 'marks' => 2],
                ['type' => 'practical', 'prompt' => 'A classmate wants to run migrate:fresh on the shared internship database to add a products table. What should they run instead, and why?', 'answer' => 'migrate', 'explanation' => 'A new migration changes the schema. migrate:fresh drops tables and would destroy existing records.', 'marks' => 2],
            ],
        ],
        [
            'month' => 3,
            'title' => 'Month 3 knowledge check',
            'passing' => 60,
            'questions' => [
                ['type' => 'mcq', 'prompt' => 'What should a React list key be when products can be reordered?', 'options' => ['The array index', 'A random number each render', 'The product id', 'The CSS class'], 'answer' => 'The product id', 'explanation' => 'The id stays with the same product when the order changes.', 'marks' => 1],
                ['type' => 'mcq', 'prompt' => 'When should the cart be cleared?', 'options' => ['Before the request', 'After a 201 response', 'After any response', 'When the button is pressed, regardless of status'], 'answer' => 'After a 201 response', 'explanation' => 'A failed request must leave the cart intact so the customer can retry.', 'marks' => 1],
                ['type' => 'mcq', 'prompt' => 'A logged-in user requests another user’s order. Which status is appropriate?', 'options' => ['200', '401', '403', '422'], 'answer' => '403', 'explanation' => 'They are authenticated and not allowed. 401 would mean they are not logged in.', 'marks' => 1],
                ['type' => 'short', 'prompt' => 'What does the application store instead of the raw password?', 'answer' => 'a hash||hash||password hash', 'explanation' => 'The framework stores a one-way hash. The password itself is not kept.', 'marks' => 2],
                ['type' => 'practical', 'prompt' => 'Explain why the order endpoint must read the product price from the database.', 'answer' => 'browser||request||client', 'explanation' => 'The client can change the JSON. The database price is the price the shop actually charges.', 'marks' => 2],
            ],
        ],
    ],
];
