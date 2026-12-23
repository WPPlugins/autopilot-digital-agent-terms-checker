=== Autopilot Digital Agent Terms Checker for WooCommerce ===
Contributors: autopilotdigital
Tags: woocommerce, ai shopping, terms and conditions, store policies, ai agents
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Helps make the terms pages that WooCommerce links ready for AI shopping agents: checks five points about agent purchases.

== Description ==

AI shopping agents can now place orders on WooCommerce stores for their users, and WooCommerce can point those agents and their shoppers to your store policy pages. Your Terms and conditions and your Refund and returns policy were probably written before agent purchases existed. This plugin helps you make the terms pages that WooCommerce links ready for AI shopping agents: it reads those pages and tells you, point by point, whether they say anything about orders placed by an AI agent.

In the WooCommerce 11.4 beta (and the upcoming 11.4), WooCommerce > Settings > AI tools > AI shopping has a "Store policies" section where you choose the pages that "AI assistants share" with shoppers. In the beta it has six page lists: Refund and returns policy, Shipping policy, Privacy policy, Terms and conditions, FAQ and Warranty policy, and a setup checklist that checks whether a Terms and conditions page is selected and published. Choosing a page there does not change what the page says. Menu and section names may change before 11.4 is released.

This plugin reads the pages your store selects in WooCommerce > Settings > Advanced > Page setup (Terms and conditions, Refund and returns, Privacy), the Shipping, FAQ and Warranty pages chosen under Store policies if your WooCommerce has them, any page about AI agents, and the page you pick on the check screen.

It checks five points:

1. Who is responsible when an AI agent gets an order wrong
2. Returns and refunds on orders placed by AI agents
3. Spend, quantity or human-approval limits for AI agents
4. Which AI agents are allowed, and how they identify themselves
5. A version date and a contact for disputes on your agent terms

For each point you get PASS (wording found, with the sentence quoted), FAIL (no wording found) or INCONCLUSIVE (your pages mention AI agents, but not clearly enough to tell). There is no score. You also get a short list of what to look at next, and a list of every page that was read.

**How it works**

* Open WooCommerce > Agent Terms Check and press the button.
* The plugin finds your Terms and conditions page, Refund and returns policy page, Privacy page, Shipping page, any FAQ or Warranty page chosen in Store policies, and any page about AI agents, and reads their text from your own database.
* It can also read pages that are still drafts, so you can check your wording before you publish it. Password-locked pages are never read.
* Nothing is written to your pages, products or orders.

**Why a plugin when there is a web version**

The same check is free on the web at checker.getautopilotdigital.com. The plugin reads your pages directly, so it also works on a store in maintenance mode, a staging copy, a store behind a password, and pages that are not published yet, none of which a web check can see. It is also one click away from the place where you edit your pages.

**What it does not do**

* It is not legal advice and it does not tell you whether any law applies to you or whether your wording is enough. It only looks for wording. Have a lawyer licensed where you sell review your terms.
* It does not write or change your pages. The How to publish tab lists the steps to add a page yourself.
* It reads the text saved in each page's main content. Text kept in separate fields by some page builders is not read, and the check says so.
* It looks at the first 100 pages by title, plus the pages WooCommerce and WordPress point to (Terms and conditions, Refund and returns, Privacy, and the Shipping, FAQ and Warranty pages from Store policies) and the page you pick.
* The messages in the check are in English.

**Free and complete**

Every feature is in this plugin and free. Nothing is locked, limited by a trial, or unlocked by a payment. Autopilot Digital LLC separately sells an optional sample pack of plain-English wording on its own website; see External services below. You do not need it to use this plugin.

== Installation ==

1. Install and activate WooCommerce.
2. Install this plugin from the Plugins screen, or upload the zip and activate it.
3. Go to WooCommerce > Agent Terms Check and press "Check my pages".

== Frequently Asked Questions ==

= Does this plugin send my page text anywhere? =

No. It makes no requests to any outside server. The check runs in your own WordPress.

= Does it track me or my visitors? =

No. It sets no cookies, loads no scripts from other sites and shows nothing on your public pages.

= What does it save? =

One setting: the agent terms page you pick on the check screen, if you pick one. Deleting the plugin removes it.

= Is a PASS a sign that my terms are good enough? =

No. A PASS means the plugin found a sentence that is about AI agents and about that point. It does not judge whether the sentence is right for your business or the law where you sell.

= Why does my page say INCONCLUSIVE when I wrote agent terms? =

The check looks for wording such as "AI agent" or "AI shopping agent" in the page title, the section headings and the sentences. Use that wording in each section heading. The How to publish tab explains this.

= Is there a paid version? =

No. This plugin has no paid version and no locked features. See External services for the separate sample pack.

= Does this change my store? =

No. It only reads pages and saves the one setting above.

== External services ==

This plugin does not connect to any external service. It makes no HTTP requests, loads no remote scripts, fonts or images, and sends no data about your site, your pages or your visitors.

The plugin contains links (on its About tab and in this readme) to a website run by the plugin author, Autopilot Digital LLC. A link opens that website only when you click it. Nothing from your site is added to the link except the plain words "wordpress-plugin", "woocommerce" and "atc-woo" in its address, which tell us the click came from this plugin. We do not see which site you came from.

* Agent Terms Checker (web version and optional sample pack): https://checker.getautopilotdigital.com/
* Its terms of service: https://checker.getautopilotdigital.com/terms
* Its privacy notice: https://checker.getautopilotdigital.com/privacy

The sample pack is a separate paid product of Autopilot Digital LLC (currently a one-time $29; checkout is currently open to buyers in the United States). It is not required, and no feature of this plugin depends on it.

== Screenshots ==

1. The check screen under WooCommerce > Agent Terms Check.
2. A result: PASS, FAIL or INCONCLUSIVE for each of the five points, with the sentence found.
3. The list of pages that were read.

== Changelog ==

= 0.1.1 =
* Display name changed to "Autopilot Digital Agent Terms Checker for WooCommerce" and slug changed to autopilot-digital-agent-terms-checker, as requested in the WordPress.org plugin review.

= 0.1.0 =
* First release.

== Upgrade Notice ==

= 0.1.0 =
First release.
